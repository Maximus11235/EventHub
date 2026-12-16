<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use EventHub\Database;

$pdo = Database::getConnection();

$anuncianteId = (int)$pdo->query("SELECT id FROM users WHERE perfil = 'anunciante' ORDER BY id ASC LIMIT 1")->fetchColumn();
$validadorId  = (int)$pdo->query("SELECT id FROM users WHERE perfil = 'validador' ORDER BY id ASC LIMIT 1")->fetchColumn();

if ($anuncianteId <= 0) {
    fwrite(STDERR, "Erro: Nenhum usuário com perfil 'anunciante' encontrado no banco.\n");
    exit(1);
}

$eventos = [
    [
        'titulo' => 'Cerrado Rock & Indie Festival 2027',
        'estabelecimento' => 'Centro Cultural Oscar Niemeyer',
        'endereco' => 'Av. Dep. Jamel Cecílio, Km 01 - Setor Fazenda Gameleira',
        'estado' => 'Goiânia, GO',
        'latitude' => -16.7186,
        'longitude' => -49.2165,
        'data_evento' => '2027-02-20 18:00:00',
        'imagem' => 'imagens/festival-rock.jpg',
        'capacidade_maxima' => 500,
        'possui_assentos_numerados' => 0,
        'fileiras' => 0,
        'colunas' => 0,
        'descricao' => 'Festival ao ar livre com 8 bandas nacionais, praça de food trucks e palco 360 graus.',
        'categorias' => [
            ['nome' => 'Pista 1º Lote', 'preco' => 90.00, 'qtd' => 250],
            ['nome' => 'Frontstage VIP', 'preco' => 180.00, 'qtd' => 150],
            ['nome' => 'Camarote Open Bar', 'preco' => 320.00, 'qtd' => 100],
        ],
    ],
    [
        'titulo' => 'Noite de Stand-Up: Humor sem Filtro',
        'estabelecimento' => 'Teatro Goiânia',
        'endereco' => 'Rua 23, 252 - Setor Central',
        'estado' => 'Goiânia, GO',
        'latitude' => -16.6789,
        'longitude' => -49.2564,
        'data_evento' => '2027-03-06 21:00:00',
        'imagem' => 'imagens/standup-teatro.jpg',
        'capacidade_maxima' => 120,
        'possui_assentos_numerados' => 1,
        'fileiras' => 6,
        'colunas' => 12,
        'descricao' => 'Espetáculo inédito de comédia stand-up com participação especial de convidados.',
        'categorias' => [
            ['nome' => 'Plateia Inferior', 'preco' => 80.00, 'qtd' => 72],
            ['nome' => 'Meia-Entrada / Estudante', 'preco' => 40.00, 'qtd' => 48],
        ],
    ],
    [
        'titulo' => 'Brasil Dev & Cloud Summit 2027',
        'estabelecimento' => 'Expo Center Norte — Pavilhão Azul',
        'endereco' => 'Rua José Bernardo Pinto, 333 - Vila Guilherme',
        'estado' => 'São Paulo, SP',
        'latitude' => -23.5135,
        'longitude' => -46.6122,
        'data_evento' => '2027-04-15 09:00:00',
        'imagem' => 'imagens/tech-summit.jpg',
        'capacidade_maxima' => 400,
        'possui_assentos_numerados' => 0,
        'fileiras' => 0,
        'colunas' => 0,
        'descricao' => 'Trilhas práticas de Arquitetura de Software, PHP moderno, Laravel, Docker e Inteligência Artificial.',
        'categorias' => [
            ['nome' => 'Passe Estudante', 'preco' => 120.00, 'qtd' => 120],
            ['nome' => 'Passe Full Developer', 'preco' => 260.00, 'qtd' => 220],
            ['nome' => 'Workshop + VIP Networking', 'preco' => 450.00, 'qtd' => 60],
        ],
    ],
    [
        'titulo' => 'Concerto Sinfônico: Clássicos do Cinema',
        'estabelecimento' => 'Sala São Paulo',
        'endereco' => 'Praça Júlio Prestes, 16 - Campos Elíseos',
        'estado' => 'São Paulo, SP',
        'latitude' => -23.5342,
        'longitude' => -46.6396,
        'data_evento' => '2027-05-08 20:00:00',
        'imagem' => 'imagens/orquestra-sinfonica.jpg',
        'capacidade_maxima' => 150,
        'possui_assentos_numerados' => 1,
        'fileiras' => 8,
        'colunas' => 12,
        'descricao' => 'Orquestra com 60 músicos executando trilhas sonoras icônicas de Hans Zimmer, John Williams e Ennio Morricone.',
        'categorias' => [
            ['nome' => 'Balcão Nobre', 'preco' => 140.00, 'qtd' => 60],
            ['nome' => 'Plateia Central', 'preco' => 220.00, 'qtd' => 90],
        ],
    ],
    [
        'titulo' => 'Sabores do Cerrado — Festival Gastronômico',
        'estabelecimento' => 'Parque Flamboyant',
        'endereco' => 'Rua 15, s/n - Jardim Goiás',
        'estado' => 'Goiânia, GO',
        'latitude' => -16.7011,
        'longitude' => -49.2374,
        'data_evento' => '2027-05-22 12:00:00',
        'imagem' => 'imagens/festival-gastronomia.jpg',
        'capacidade_maxima' => 350,
        'possui_assentos_numerados' => 0,
        'fileiras' => 0,
        'colunas' => 0,
        'descricao' => 'Degustação de pratos regionais, aula-show com chefs convidados e harmonização de cervejas artesanais.',
        'categorias' => [
            ['nome' => 'Entrada + Taça Oficial', 'preco' => 55.00, 'qtd' => 250],
            ['nome' => 'Passaporte Degustação Livre', 'preco' => 165.00, 'qtd' => 100],
        ],
    ],
    [
        'titulo' => 'Final Nacional Arena E-Sports Championship',
        'estabelecimento' => 'Arena BRB Nilson Nelson',
        'endereco' => 'SRPN Trecho 1 - Asa Norte',
        'estado' => 'Brasília, DF',
        'latitude' => -15.7836,
        'longitude' => -47.8992,
        'data_evento' => '2027-06-19 14:00:00',
        'imagem' => 'imagens/esports-arena.jpg',
        'capacidade_maxima' => 200,
        'possui_assentos_numerados' => 1,
        'fileiras' => 8,
        'colunas' => 15,
        'descricao' => 'Grande final presencial com telões LED 4K, meet & greet com pro-players e arena free-to-play.',
        'categorias' => [
            ['nome' => 'Arquibancada Gamer', 'preco' => 75.00, 'qtd' => 140],
            ['nome' => 'Cadeira Gold + Kit Exclusivo', 'preco' => 190.00, 'qtd' => 60],
        ],
    ],
    [
        'titulo' => 'Night Run Goiânia 10K & 5K',
        'estabelecimento' => 'Praça Cívica Dr. Pedro Ludovico',
        'endereco' => 'Praça Dr. Pedro Ludovico Teixeira - Setor Central',
        'estado' => 'Goiânia, GO',
        'latitude' => -16.6799,
        'longitude' => -49.2550,
        'data_evento' => '2027-07-10 19:30:00',
        'imagem' => 'imagens/corrida-noturna.jpg',
        'capacidade_maxima' => 600,
        'possui_assentos_numerados' => 0,
        'fileiras' => 0,
        'colunas' => 0,
        'descricao' => 'Corrida de rua noturna com percursos de 5 km e 10 km, kit atleta com camiseta dry-fit e medalha finisher.',
        'categorias' => [
            ['nome' => 'Kit Básico (Número + Medalha)', 'preco' => 85.00, 'qtd' => 350],
            ['nome' => 'Kit Completo (Camiseta + Sacochila)', 'preco' => 135.00, 'qtd' => 250],
        ],
    ],
    [
        'titulo' => 'Geek & Anime Universe Expo',
        'estabelecimento' => 'Centro de Convenções de Goiânia',
        'endereco' => 'Rua 4, 1400 - Setor Central',
        'estado' => 'Goiânia, GO',
        'latitude' => -16.6744,
        'longitude' => -49.2603,
        'data_evento' => '2027-08-14 10:00:00',
        'imagem' => 'imagens/feira-geek.jpg',
        'capacidade_maxima' => 450,
        'possui_assentos_numerados' => 0,
        'fileiras' => 0,
        'colunas' => 0,
        'descricao' => 'Concurso nacional de cosplay, estúdio de impressão 3D ao vivo, painéis de dublagem e artistas independentes.',
        'categorias' => [
            ['nome' => 'Ingresso Diário', 'preco' => 65.00, 'qtd' => 300],
            ['nome' => 'Passaporte Cosplayer / VIP', 'preco' => 140.00, 'qtd' => 150],
        ],
    ],
];

$baseFallback = __DIR__ . '/../imagens/capaIngresso.jpg';$laravelImgDir = __DIR__ . '/../frontend-laravel/public/imagens';
if (!is_dir($laravelImgDir)) {
    mkdir($laravelImgDir, 0775, true);
}

$stmtCheck =$pdo->prepare('SELECT id FROM events WHERE titulo = :titulo LIMIT 1');
$stmtInsertEv =$pdo->prepare(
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
$stmtInsertCat =$pdo->prepare(
    'INSERT INTO ticket_types (event_id, nome, preco, quantidade_total, quantidade_disponivel)
     VALUES (:event_id, :nome, :preco, :total, :disponivel)'
);
$stmtInsertVal =$pdo->prepare(
    'INSERT IGNORE INTO event_validators (event_id, validador_id) VALUES (:event_id, :validador_id)'
);

$inseridos = 0;

foreach ($eventos as$ev) {
    // Garante arquivo de imagem válido nas duas pastas até que a imagem definitiva seja substituída
    $relPath =$ev['imagem'];
    $rootFile = __DIR__ . '/../' .$relPath;
    $laravelFile = __DIR__ . '/../frontend-laravel/public/' .$relPath;

    if (!file_exists($rootFile) && file_exists($baseFallback)) {
        copy($baseFallback,$rootFile);
    }
    if (file_exists($rootFile) && !file_exists($laravelFile)) {
        copy($rootFile,$laravelFile);
    }

    $stmtCheck->execute([':titulo' =>$ev['titulo']]);
    if ($stmtCheck->fetch()) {
        echo "[Pulado] Já existe: {$ev['titulo']}\n";
        continue;
    }

    $pdo->beginTransaction();
    try {
        $stmtInsertEv->execute([
            ':anunciante_id'     => $anuncianteId,
            ':titulo'            => $ev['titulo'],
            ':estabelecimento'   => $ev['estabelecimento'],
            ':endereco'          => $ev['endereco'],
            ':estado'            => $ev['estado'],
            ':latitude'          => $ev['latitude'],
            ':longitude'         => $ev['longitude'],
            ':data_evento'       => $ev['data_evento'],
            ':imagem'            => $relPath,
            ':capacidade_maxima' => $ev['capacidade_maxima'],
            ':possui_assentos'   => $ev['possui_assentos_numerados'],
            ':fileiras'          => $ev['fileiras'],
            ':colunas'           => $ev['colunas'],
            ':descricao'         => $ev['descricao'],
            ':status'            => 'ativo',
        ]);

        $newEventId = (int)$pdo->lastInsertId();

        foreach ($ev['categorias'] as $cat) {$stmtInsertCat->execute([
                ':event_id'   => $newEventId,
                ':nome'       => $cat['nome'],
                ':preco'      => $cat['preco'],
                ':total'      => $cat['qtd'],
                ':disponivel' => $cat['qtd'],
            ]);
        }

        if ($validadorId > 0) {$stmtInsertVal->execute([
                ':event_id'     => $newEventId,
                ':validador_id' => $validadorId,
            ]);
        }

        $pdo->commit();$inseridos++;
        echo "[Criado #{$newEventId}] {$ev['titulo']} ({$relPath})\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {$pdo->rollBack();
        }
        fwrite(STDERR, "Erro ao inserir '{$ev['titulo']}': " . $e->getMessage() . "\n");
    }
}

echo "\nConcluído: {$inseridos} novo(s) evento(s) populado(s) no MySQL.\n";
