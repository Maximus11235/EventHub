<?php

declare(strict_types=1);

namespace EventHub\Repositories;

use DateTimeImmutable;
use DomainException;
use PDO;
use PDOException;
use Throwable;

final class EventRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    private function assertIsAdvertiser(int $userId): void
    {
        $stmt = $this->pdo->prepare('SELECT perfil FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        if (!$row || $row['perfil'] !== 'anunciante') {
            throw new DomainException('Apenas contas com perfil Anunciante podem gerenciar eventos.', 403);
        }
    }

    public function listActive(?string $search = null): array
    {
        $sql = "SELECT * FROM events WHERE status = 'ativo' AND data_evento >= NOW()";
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $sql .= ' AND (titulo LIKE :q1 OR estado LIKE :q2 OR estabelecimento LIKE :q3 OR endereco LIKE :q4)';
            $params = [
                ':q1' => $term,
                ':q2' => $term,
                ':q3' => $term,
                ':q4' => $term,
            ];
        }

        $sql .= ' ORDER BY data_evento ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn(array $row) => $this->hydrateEvent($row), $stmt->fetchAll());
    }

    public function listByAdvertiser(int $anuncianteId): array
    {
        $this->assertIsAdvertiser($anuncianteId);

        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE anunciante_id = :id ORDER BY criado_em DESC');
        $stmt->execute([':id' => $anuncianteId]);

        return array_map(fn(array $row) => $this->hydrateEvent($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateEvent($row) : null;
    }

    public function create(int $anuncianteId, array $data): array
    {
        $this->assertIsAdvertiser($anuncianteId);

        $capacidade = (int) ($data['capacidade_maxima'] ?? 0);
        $categorias = $data['categorias'] ?? [];

        if ($capacidade <= 0 || empty($categorias)) {
            throw new DomainException('Informe capacidade máxima válida e ao menos uma categoria.', 422);
        }

        $somaLotes = 0;
        foreach ($categorias as $cat) {
            $qtd = (int) ($cat['quantidade_disponivel'] ?? 0);
            $preco = (float) ($cat['preco'] ?? 0);
            if (trim((string) ($cat['nome'] ?? '')) === '' || $qtd <= 0 || $preco < 0) {
                throw new DomainException('Todas as categorias devem possuir nome, preço e quantidade válidos.', 422);
            }
            $somaLotes += $qtd;
        }

        if ($somaLotes > $capacidade) {
            throw new DomainException("A soma dos lotes ({$somaLotes}) ultrapassa a capacidade máxima ({$capacidade}).", 422);
        }

        $possuiAssentos = !empty($data['possui_assentos_numerados']) ? 1 : 0;
        $fileiras = $possuiAssentos ? max(1, (int) ($data['fileiras'] ?? 5)) : 0;
        $colunas  = $possuiAssentos ? max(1, (int) ($data['colunas'] ?? 8)) : 0;

        $this->pdo->beginTransaction();
        try {
            $stmtEv = $this->pdo->prepare(
                'INSERT INTO events (
                    anunciante_id, titulo, estabelecimento, endereco, estado,
                    latitude, longitude, data_evento, imagem, capacidade_maxima,
                    possui_assentos_numerados, fileiras, colunas, descricao, status
                 ) VALUES (
                    :anunciante_id, :titulo, :estabelecimento, :endereco, :estado,
                    :latitude, :longitude, :data_evento, :imagem, :capacidade_maxima,
                    :possui_assentos, :fileiras, :colunas, :descricao, :status
                 )'
            );
            $stmtEv->execute([
                ':anunciante_id'     => $anuncianteId,
                ':titulo'            => trim((string) $data['titulo']),
                ':estabelecimento'   => trim((string) $data['estabelecimento']),
                ':endereco'          => trim((string) $data['endereco']),
                ':estado'            => trim((string) $data['estado']),
                ':latitude'          => (float) ($data['latitude'] ?? -16.6869),
                ':longitude'         => (float) ($data['longitude'] ?? -49.2648),
                ':data_evento'       => (string) $data['data_evento'],
                ':imagem' => trim((string) ($data['imagem'] ?? '')) !== '' ? trim((string) $data['imagem']) : 'imagens/capaIngresso.jpg',
                ':capacidade_maxima' => $capacidade,
                ':possui_assentos'   => $possuiAssentos,
                ':fileiras'          => $fileiras,
                ':colunas'           => $colunas,
                ':descricao'         => trim((string) ($data['descricao'] ?? '')),
                ':status'            => 'ativo',
            ]);

            $eventId = (int) $this->pdo->lastInsertId();

            $stmtCat = $this->pdo->prepare(
                'INSERT INTO ticket_types (event_id, nome, preco, quantidade_total, quantidade_disponivel)
                 VALUES (:event_id, :nome, :preco, :total, :disponivel)'
            );

            foreach ($categorias as $cat) {
                $qtd = (int) $cat['quantidade_disponivel'];
                $stmtCat->execute([
                    ':event_id'   => $eventId,
                    ':nome'       => trim((string) $cat['nome']),
                    ':preco'      => (float) $cat['preco'],
                    ':total'      => $qtd,
                    ':disponivel' => $qtd,
                ]);
            }

            if (!empty($data['validadores']) && is_array($data['validadores'])) {
                foreach ($data['validadores'] as $identificador) {
                    $this->linkValidatorInternal($eventId, (string) $identificador);
                }
            }

            $this->pdo->commit();
            return $this->findById($eventId);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $eventId, int $anuncianteId, array $data): array
    {
        $this->assertIsAdvertiser($anuncianteId);
        $current = $this->assertEventOwner($eventId, $anuncianteId);

        $titulo = trim((string) ($data['titulo'] ?? ''));
        $estabelecimento = trim((string) ($data['estabelecimento'] ?? ''));
        $endereco = trim((string) ($data['endereco'] ?? ''));
        $estado = trim((string) ($data['estado'] ?? ''));
        $dataEvento = $this->normalizeEventDate((string) ($data['data_evento'] ?? ''));
        $capacidade = (int) ($data['capacidade_maxima'] ?? 0);

        if ($titulo === '' || $estabelecimento === '' || $endereco === '' || $estado === '' || $capacidade <= 0) {
            throw new DomainException('Preencha todos os campos obrigatórios e uma capacidade máxima válida.', 422);
        }

        $statusValidos = ['ativo', 'encerrado', 'cancelado'];
        $status = array_key_exists('status', $data)
            ? trim((string) $data['status'])
            : (string) $current['status'];
        if (!in_array($status, $statusValidos, true)) {
            throw new DomainException("O status deve ser 'ativo', 'encerrado' ou 'cancelado'.", 422);
        }

        $stmtSoldTotal = $this->pdo->prepare(
            "SELECT COUNT(*) FROM issued_tickets WHERE event_id = :event_id AND status <> 'cancelado'"
        );
        $stmtSoldTotal->execute([':event_id' => $eventId]);
        $totalVendidos = (int) $stmtSoldTotal->fetchColumn();

        if ($capacidade < $totalVendidos) {
            throw new DomainException("A capacidade máxima ({$capacidade}) não pode ser inferior aos ingressos já vendidos ({$totalVendidos}).", 422);
        }

        $categorias = $data['categorias'] ?? null;
        if (is_array($categorias)) {
            if (empty($categorias)) {
                throw new DomainException('O evento deve possuir ao menos uma categoria de ingresso.', 422);
            }
            $somaLotes = 0;
            foreach ($categorias as $cat) {
                $qtdTotal = (int) ($cat['quantidade_total'] ?? ($cat['quantidade_disponivel'] ?? 0));
                $preco = (float) ($cat['preco'] ?? 0);
                if (trim((string) ($cat['nome'] ?? '')) === '' || $qtdTotal <= 0 || $preco < 0) {
                    throw new DomainException('Todas as categorias devem possuir nome, preço e lote válidos.', 422);
                }
                $somaLotes += $qtdTotal;
            }
            if ($somaLotes > $capacidade) {
                throw new DomainException("A soma dos lotes ({$somaLotes}) ultrapassa a capacidade máxima ({$capacidade}).", 422);
            }
        } else {
            $stmtLotsTotal = $this->pdo->prepare(
                'SELECT COALESCE(SUM(quantidade_total), 0) FROM ticket_types WHERE event_id = :event_id'
            );
            $stmtLotsTotal->execute([':event_id' => $eventId]);
            $somaLotesAtual = (int) $stmtLotsTotal->fetchColumn();

            if ($capacidade < $somaLotesAtual) {
                throw new DomainException("A capacidade máxima ({$capacidade}) não pode ser inferior à soma dos lotes cadastrados ({$somaLotesAtual}).", 422);
            }
        }

        $possuiAssentos = array_key_exists('possui_assentos_numerados', $data)
            ? (!empty($data['possui_assentos_numerados']) ? 1 : 0)
            : (int) $current['possui_assentos_numerados'];

        if ($possuiAssentos === 0 && (int) $current['possui_assentos_numerados'] === 1) {
            $stmtSoldSeats = $this->pdo->prepare(
                "SELECT COUNT(*) FROM issued_tickets
                 WHERE event_id = :event_id AND status <> 'cancelado' AND codigo_assento IS NOT NULL"
            );
            $stmtSoldSeats->execute([':event_id' => $eventId]);
            if ((int) $stmtSoldSeats->fetchColumn() > 0) {
                throw new DomainException('Não é possível desativar assentos numerados em um evento que já possui assentos vendidos.', 409);
            }
        }

        $defaultFileiras = (int) $current['fileiras'] > 0 ? (int) $current['fileiras'] : 5;
        $defaultColunas  = (int) $current['colunas'] > 0 ? (int) $current['colunas'] : 8;
        $fileiras = $possuiAssentos ? max(1, (int) ($data['fileiras'] ?? $defaultFileiras)) : 0;
        $colunas  = $possuiAssentos ? max(1, (int) ($data['colunas'] ?? $defaultColunas)) : 0;

        $latitude = array_key_exists('latitude', $data) && is_numeric($data['latitude'])
            ? (float) $data['latitude']
            : (float) $current['latitude'];
        $longitude = array_key_exists('longitude', $data) && is_numeric($data['longitude'])
            ? (float) $data['longitude']
            : (float) $current['longitude'];
        $imagem = trim((string) ($data['imagem'] ?? ''));
        $descricao = array_key_exists('descricao', $data)
            ? trim((string) $data['descricao'])
            : (string) ($current['descricao'] ?? '');

        $this->pdo->beginTransaction();
        try {
            $stmtUp = $this->pdo->prepare(
                'UPDATE events SET
                    titulo = :titulo,
                    estabelecimento = :estabelecimento,
                    endereco = :endereco,
                    estado = :estado,
                    latitude = :latitude,
                    longitude = :longitude,
                    data_evento = :data_evento,
                    capacidade_maxima = :capacidade_maxima,
                    imagem = COALESCE(NULLIF(:imagem, \'\'), imagem),
                    possui_assentos_numerados = :possui_assentos,
                    fileiras = :fileiras,
                    colunas = :colunas,
                    descricao = :descricao,
                    status = :status
                 WHERE id = :id AND anunciante_id = :anunciante_id'
            );
            $stmtUp->execute([
                ':titulo'            => $titulo,
                ':estabelecimento'   => $estabelecimento,
                ':endereco'          => $endereco,
                ':estado'            => $estado,
                ':latitude'          => $latitude,
                ':longitude'         => $longitude,
                ':data_evento'       => $dataEvento,
                ':imagem'            => $imagem,
                ':capacidade_maxima' => $capacidade,
                ':possui_assentos'   => $possuiAssentos,
                ':fileiras'          => $fileiras,
                ':colunas'           => $colunas,
                ':descricao'         => $descricao,
                ':status'            => $status,
                ':id'                => $eventId,
                ':anunciante_id'     => $anuncianteId,
            ]);

            if (is_array($categorias)) {
                $stmtExisting = $this->pdo->prepare('SELECT id FROM ticket_types WHERE event_id = :event_id');
                $stmtExisting->execute([':event_id' => $eventId]);
                $existingIds = array_map('intval', array_column($stmtExisting->fetchAll(), 'id'));
                $keptIds = [];

                $stmtSoldCat = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM issued_tickets WHERE ticket_type_id = :tt_id AND status <> 'cancelado'"
                );
                $stmtUpdateCat = $this->pdo->prepare(
                    'UPDATE ticket_types
                     SET nome = :nome, preco = :preco, quantidade_total = :total, quantidade_disponivel = :disponivel
                     WHERE id = :id AND event_id = :event_id'
                );
                $stmtInsertCat = $this->pdo->prepare(
                    'INSERT INTO ticket_types (event_id, nome, preco, quantidade_total, quantidade_disponivel)
                     VALUES (:event_id, :nome, :preco, :total, :disponivel)'
                );

                foreach ($categorias as $cat) {
                    $catId = (int) ($cat['id'] ?? 0);
                    $nomeCat = trim((string) $cat['nome']);
                    $precoCat = (float) $cat['preco'];
                    $totalCat = (int) ($cat['quantidade_total'] ?? ($cat['quantidade_disponivel'] ?? 0));

                    if ($catId > 0 && in_array($catId, $existingIds, true)) {
                        $stmtSoldCat->execute([':tt_id' => $catId]);
                        $soldInCat = (int) $stmtSoldCat->fetchColumn();
                        if ($totalCat < $soldInCat) {
                            throw new DomainException("O lote da categoria '{$nomeCat}' ({$totalCat}) não pode ser menor que os ingressos já vendidos ({$soldInCat}).", 422);
                        }
                        $stmtUpdateCat->execute([
                            ':nome'       => $nomeCat,
                            ':preco'      => $precoCat,
                            ':total'      => $totalCat,
                            ':disponivel' => $totalCat - $soldInCat,
                            ':id'         => $catId,
                            ':event_id'   => $eventId,
                        ]);
                        $keptIds[] = $catId;
                    } else {
                        $stmtInsertCat->execute([
                            ':event_id'   => $eventId,
                            ':nome'       => $nomeCat,
                            ':preco'      => $precoCat,
                            ':total'      => $totalCat,
                            ':disponivel' => $totalCat,
                        ]);
                    }
                }

                $toDelete = array_diff($existingIds, $keptIds);
                $stmtDeleteCat = $this->pdo->prepare('DELETE FROM ticket_types WHERE id = :id AND event_id = :event_id');
                foreach ($toDelete as $delId) {
                    $stmtSoldCat->execute([':tt_id' => $delId]);
                    if ((int) $stmtSoldCat->fetchColumn() > 0) {
                        throw new DomainException('Não é possível remover uma categoria que já possui ingressos vendidos.', 409);
                    }
                    $stmtDeleteCat->execute([':id' => $delId, ':event_id' => $eventId]);
                }
            }

            $this->pdo->commit();
            return $this->findById($eventId);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function patch(int $eventId, int $anuncianteId, array $data): array
    {
        $this->assertIsAdvertiser($anuncianteId);
        $current = $this->assertEventOwner($eventId, $anuncianteId);

        $allowedFields = [
            'titulo', 'estabelecimento', 'endereco', 'estado',
            'latitude', 'longitude', 'data_evento', 'imagem',
            'capacidade_maxima', 'possui_assentos_numerados',
            'fileiras', 'colunas', 'descricao', 'status', 'categorias',
        ];
        $ignoredMetaFields = ['id', 'anunciante_id'];
        $immutableFields = ['criado_em'];

        $patchFields = [];
        foreach ($data as $key => $value) {
            if (in_array($key, $ignoredMetaFields, true)) {
                continue;
            }
            if (in_array($key, $immutableFields, true)) {
                throw new DomainException("O campo '{$key}' é imutável e não pode ser alterado.", 422);
            }
            if (!in_array($key, $allowedFields, true)) {
                throw new DomainException("O campo '{$key}' não é permitido para atualização.", 422);
            }
            $patchFields[$key] = $value;
        }

        if (empty($patchFields)) {
            throw new DomainException('Envie ao menos um campo válido para atualização parcial (PATCH).', 422);
        }

        foreach (['titulo', 'estabelecimento', 'endereco', 'estado', 'data_evento', 'status', 'imagem'] as $strField) {
            if (array_key_exists($strField, $patchFields) && (!is_string($patchFields[$strField]) || trim($patchFields[$strField]) === '')) {
                throw new DomainException("O campo '{$strField}' deve ser uma string não vazia.", 422);
            }
        }

        if (array_key_exists('descricao', $patchFields) && !is_string($patchFields['descricao'])) {
            throw new DomainException("O campo 'descricao' deve ser uma string.", 422);
        }

        foreach (['latitude', 'longitude'] as $coordField) {
            if (array_key_exists($coordField, $patchFields) && !is_numeric($patchFields[$coordField])) {
                throw new DomainException("O campo '{$coordField}' deve ser numérico.", 422);
            }
        }

        if (array_key_exists('capacidade_maxima', $patchFields)) {
            if (filter_var($patchFields['capacidade_maxima'], FILTER_VALIDATE_INT) === false || (int) $patchFields['capacidade_maxima'] <= 0) {
                throw new DomainException('A capacidade máxima deve ser um número inteiro maior que zero.', 422);
            }
        }

        if (array_key_exists('possui_assentos_numerados', $patchFields) && !is_bool($patchFields['possui_assentos_numerados']) && !in_array($patchFields['possui_assentos_numerados'], [0, 1], true)) {
            throw new DomainException("O campo 'possui_assentos_numerados' deve ser booleano (true/false ou 0/1).", 422);
        }

        foreach (['fileiras', 'colunas'] as $dimField) {
            if (array_key_exists($dimField, $patchFields) && (filter_var($patchFields[$dimField], FILTER_VALIDATE_INT) === false || (int) $patchFields[$dimField] <= 0)) {
                throw new DomainException("O campo '{$dimField}' deve ser um número inteiro maior que zero.", 422);
            }
        }

        if (array_key_exists('categorias', $patchFields) && !is_array($patchFields['categorias'])) {
            throw new DomainException("O campo 'categorias' deve ser um array.", 422);
        }

        $merged = [
            'titulo'                    => array_key_exists('titulo', $patchFields) ? $patchFields['titulo'] : $current['titulo'],
            'estabelecimento'           => array_key_exists('estabelecimento', $patchFields) ? $patchFields['estabelecimento'] : $current['estabelecimento'],
            'endereco'                  => array_key_exists('endereco', $patchFields) ? $patchFields['endereco'] : $current['endereco'],
            'estado'                    => array_key_exists('estado', $patchFields) ? $patchFields['estado'] : $current['estado'],
            'latitude'                  => array_key_exists('latitude', $patchFields) ? $patchFields['latitude'] : $current['latitude'],
            'longitude'                 => array_key_exists('longitude', $patchFields) ? $patchFields['longitude'] : $current['longitude'],
            'data_evento'               => array_key_exists('data_evento', $patchFields) ? $patchFields['data_evento'] : $current['data_evento'],
            'imagem'                    => array_key_exists('imagem', $patchFields) ? $patchFields['imagem'] : $current['imagem'],
            'capacidade_maxima'         => array_key_exists('capacidade_maxima', $patchFields) ? $patchFields['capacidade_maxima'] : $current['capacidade_maxima'],
            'possui_assentos_numerados' => array_key_exists('possui_assentos_numerados', $patchFields) ? $patchFields['possui_assentos_numerados'] : $current['possui_assentos_numerados'],
            'fileiras'                  => array_key_exists('fileiras', $patchFields) ? $patchFields['fileiras'] : $current['fileiras'],
            'colunas'                   => array_key_exists('colunas', $patchFields) ? $patchFields['colunas'] : $current['colunas'],
            'descricao'                 => array_key_exists('descricao', $patchFields) ? $patchFields['descricao'] : ($current['descricao'] ?? ''),
            'status'                    => array_key_exists('status', $patchFields) ? $patchFields['status'] : $current['status'],
        ];

        if (array_key_exists('categorias', $patchFields)) {
            $merged['categorias'] = $patchFields['categorias'];
        }

        return $this->update($eventId, $anuncianteId, $merged);
    }

    public function assignValidator(int $eventId, int $anuncianteId, string $identificador): array
    {
        $this->assertIsAdvertiser($anuncianteId);
        $this->assertEventOwner($eventId, $anuncianteId);
        $this->linkValidatorInternal($eventId, $identificador);

        return $this->findById($eventId);
    }

    public function removeValidator(int $eventId, int $anuncianteId, int $validadorId): array
    {
        $this->assertIsAdvertiser($anuncianteId);
        $this->assertEventOwner($eventId, $anuncianteId);

        $stmt = $this->pdo->prepare(
            'DELETE FROM event_validators WHERE event_id = :event_id AND validador_id = :validador_id'
        );
        $stmt->execute([
            ':event_id'     => $eventId,
            ':validador_id' => $validadorId,
        ]);

        return $this->findById($eventId);
    }

    // public function delete(int $eventId, int $anuncianteId): void
    // {
    //     $this->assertIsAdvertiser($anuncianteId);

    //     try {
    //         $stmt = $this->pdo->prepare(
    //             'DELETE FROM events WHERE id = :id AND anunciante_id = :anunciante_id'
    //         );
    //         $stmt->execute([
    //             ':id'            => $eventId,
    //             ':anunciante_id' => $anuncianteId,
    //         ]);

    //         if ($stmt->rowCount() === 0) {
    //             throw new DomainException('Evento não encontrado ou sem permissão para exclusão.', 404);
    //         }
    //     } catch (PDOException $e) {
    //         if ($e->getCode() === '23000') {
    //             throw new DomainException('Não é possível excluir um evento que já possui ingressos vendidos.', 409);
    //         }
    //         throw $e;
    //     }
    // }

    public function delete(int $eventId, int $anuncianteId): void
    {
        $this->assertIsAdvertiser($anuncianteId);
        $this->assertEventOwner($eventId, $anuncianteId);

        $this->pdo->beginTransaction();
        try {
            $stmtLock = $this->pdo->prepare(
                'SELECT id FROM events WHERE id = :id AND anunciante_id = :anunciante_id FOR UPDATE'
            );
            $stmtLock->execute([
                ':id'            => $eventId,
                ':anunciante_id' => $anuncianteId,
            ]);

            if (!$stmtLock->fetch()) {
                throw new DomainException('Evento não encontrado ou sem permissão para exclusão.', 404);
            }

            $stmtTickets = $this->pdo->prepare(
                'SELECT COUNT(*) FROM issued_tickets WHERE event_id = :event_id'
            );
            $stmtTickets->execute([':event_id' => $eventId]);
            $totalEmitidos = (int) $stmtTickets->fetchColumn();

            if ($totalEmitidos > 0) {
                throw new DomainException(
                    "Não é possível excluir este evento: já existem {$totalEmitidos} ingresso(s) emitido(s).",
                    409
                );
            }

            $stmt = $this->pdo->prepare(
                'DELETE FROM events WHERE id = :id AND anunciante_id = :anunciante_id'
            );
            $stmt->execute([
                ':id'            => $eventId,
                ':anunciante_id' => $anuncianteId,
            ]);

            $this->pdo->commit();
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if (($e->errorInfo[0] ?? $e->getCode()) === '23000') {
                throw new DomainException('Não é possível excluir um evento que já possui ingressos vendidos.', 409);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
    
    private function assertEventOwner(int $eventId, int $anuncianteId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $eventId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new DomainException('Evento não encontrado.', 404);
        }

        if ((int) $row['anunciante_id'] !== $anuncianteId) {
            throw new DomainException('Este evento não pertence ao anunciante autenticado.', 403);
        }

        return $row;
    }

    private function normalizeEventDate(string $rawDate): string
    {
        $rawDate = trim($rawDate);
        if ($rawDate === '') {
            throw new DomainException('A data do evento é obrigatória.', 422);
        }

        try {
            $dt = new DateTimeImmutable(str_replace('T', ' ', $rawDate));
        } catch (Throwable) {
            throw new DomainException('Data do evento inválida.', 422);
        }

        return $dt->format('Y-m-d H:i:s');
    }

    private function linkValidatorInternal(int $eventId, string $identificador): void
    {
        $term = trim($identificador);
        if ($term === '') {
            throw new DomainException('Informe o e-mail, documento ou nome de usuário do validador.', 422);
        }

        $stmt = $this->pdo->prepare(
            "SELECT id, perfil FROM users
             WHERE LOWER(email) = LOWER(:q1)
                OR LOWER(nome_usuario) = LOWER(:q2)
                OR documento = :q3
             LIMIT 1"
        );
        $stmt->execute([
            ':q1' => $term,
            ':q2' => $term,
            ':q3' => $term,
        ]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new DomainException("Nenhum usuário encontrado para '{$term}'.", 404);
        }

        if ($user['perfil'] !== 'validador') {
            throw new DomainException("O usuário '{$term}' não possui perfil de Validador.", 422);
        }

        $ins = $this->pdo->prepare(
            'INSERT IGNORE INTO event_validators (event_id, validador_id) VALUES (:event_id, :validador_id)'
        );
        $ins->execute([
            ':event_id'     => $eventId,
            ':validador_id' => (int) $user['id'],
        ]);
    }

    private function hydrateEvent(array $row): array
    {
        $eventId = (int) $row['id'];

        $stmtCat = $this->pdo->prepare(
            'SELECT id, nome, preco, quantidade_total, quantidade_disponivel
             FROM ticket_types
             WHERE event_id = :event_id
             ORDER BY preco ASC'
        );
        $stmtCat->execute([':event_id' => $eventId]);
        $categorias = array_map(static fn(array $c) => [
            'id'                    => (int) $c['id'],
            'nome'                  => $c['nome'],
            'preco'                 => (float) $c['preco'],
            'quantidade_total'      => (int) $c['quantidade_total'],
            'quantidade_disponivel' => (int) $c['quantidade_disponivel'],
        ], $stmtCat->fetchAll());

        $stmtSeats = $this->pdo->prepare(
            "SELECT codigo_assento
             FROM issued_tickets
             WHERE event_id = :event_id AND status <> 'cancelado' AND codigo_assento IS NOT NULL"
        );
        $stmtSeats->execute([':event_id' => $eventId]);
        $ocupados = array_column($stmtSeats->fetchAll(), 'codigo_assento');

        $stmtVal = $this->pdo->prepare(
            'SELECT u.id, u.nome_usuario, u.nome_completo, u.email
             FROM event_validators ev
             INNER JOIN users u ON u.id = ev.validador_id
             WHERE ev.event_id = :event_id
             ORDER BY u.nome_completo ASC'
        );
        $stmtVal->execute([':event_id' => $eventId]);
        $validadores = array_map(static fn(array $v) => [
            'id'            => (int) $v['id'],
            'nome_usuario'  => $v['nome_usuario'],
            'nome_completo' => $v['nome_completo'],
            'email'         => $v['email'],
        ], $stmtVal->fetchAll());

        $dt = new DateTimeImmutable((string) $row['data_evento']);

        return [
            'id'                        => $eventId,
            'anunciante_id'             => (int) $row['anunciante_id'],
            'titulo'                    => $row['titulo'],
            'estabelecimento'           => $row['estabelecimento'],
            'endereco'                  => $row['endereco'],
            'estado'                    => $row['estado'],
            'latitude'                  => (float) $row['latitude'],
            'longitude'                 => (float) $row['longitude'],
            'data_evento'               => $dt->format('Y-m-d\TH:i:s'),
            'data_formatada'            => $dt->format('d/m/Y \à\s H:i'),
            'imagem'                    => $row['imagem'],
            'capacidade_maxima'         => (int) $row['capacidade_maxima'],
            'possui_assentos_numerados' => (bool) $row['possui_assentos_numerados'],
            'fileiras'                  => (int) $row['fileiras'],
            'colunas'                   => (int) $row['colunas'],
            'assentos_ocupados'         => $ocupados,
            'descricao'                 => $row['descricao'],
            'status'                    => $row['status'],
            'categorias'                => $categorias,
            'validadores'               => $validadores,
        ];
    }
}
