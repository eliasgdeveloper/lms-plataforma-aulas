<?php
/**
 * Cria/atualiza de forma idempotente o curso de CorelDRAW (2021-2024 PT-BR),
 * seguindo exatamente os moldes do curso modelo (PHP em Missao):
 * - 10 modulos tematicos em ordem
 * - Resumo da missao (texto), Video (YouTube embed / Drive preview), Guia (PDF)
 * - Cards flip (10 cards por modulo + memo), Referencia oficial (link)
 * - Quiz (10 questoes: mcq, input, match) por modulo
 * - Provas (30 questoes, anti-cola, 30 min, 1 tentativa) nos modulos-chave 1, 3, 5, 9 e 10
 * - XP gamificado automatico (10 XP por item concluido)
 */
require dirname(__DIR__) . '/vendor/autoload.php';
$app = require_once dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function q_mcq(string $q, array $options, int $answer): array
{
    return ['q' => $q, 'type' => 'mcq', 'options' => $options, 'answer' => $answer];
}

function q_input(string $q, string $answerText, ?string $note = null): array
{
    $row = ['q' => $q, 'type' => 'input', 'answer_text' => $answerText];
    if ($note) {
        $row['note'] = $note;
    }
    return $row;
}

function q_match(string $q, array $pairs): array
{
    return ['q' => $q, 'type' => 'match', 'pairs' => $pairs];
}

function flip(string $front, string $back, string $kind): array
{
    return ['front' => $front, 'back' => $back, 'kind' => $kind];
}

function quizPack(string $titulo, array $questions, string $success): array
{
    return [
        'titulo' => $titulo,
        'pass_score' => 70,
        'max_attempts' => 3,
        'mode' => 'quiz',
        'success_message' => $success,
        'questions' => $questions,
    ];
}

function provaPack(string $titulo, array $questions, string $intro, string $success): array
{
    return [
        'titulo' => $titulo,
        'pass_score' => 70,
        'max_attempts' => 1,
        'time_limit_sec' => 1800,
        'mode' => 'prova',
        'leave_warning' => true,
        'anti_cheat' => true,
        'camera_sim' => true,
        'intro' => $intro,
        'success_message' => $success,
        'questions' => $questions,
    ];
}

function upsertAula(int $cursoId, int $ordem, string $titulo, string $descricao): int
{
    $existing = DB::table('aulas')
        ->where('curso_id', $cursoId)
        ->where('ordem', $ordem)
        ->first();

    $payload = [
        'curso_id' => $cursoId,
        'titulo' => $titulo,
        'descricao' => $descricao,
        'ordem' => $ordem,
        'is_hidden' => 0,
        'updated_at' => now(),
    ];

    if ($existing) {
        DB::table('aulas')->where('id', $existing->id)->update($payload);
        return (int) $existing->id;
    }

    $payload['created_at'] = now();
    return (int) DB::table('aulas')->insertGetId($payload);
}

function upsertConteudo(int $aulaId, string $titulo, string $tipo, ?string $url, ?string $arquivo, string $descricao, int $ordem, int $allowDownload = 0): int
{
    $existing = DB::table('conteudos')
        ->where('aula_id', $aulaId)
        ->where('titulo', $titulo)
        ->first();

    $payload = [
        'aula_id' => $aulaId,
        'titulo' => $titulo,
        'descricao' => $descricao,
        'tipo' => $tipo,
        'url' => $url,
        'arquivo' => $arquivo,
        'ordem' => $ordem,
        'is_hidden' => 0,
        'updated_at' => now(),
    ];
    if (Schema::hasColumn('conteudos', 'allow_download_student')) {
        $payload['allow_download_student'] = $allowDownload;
    }
    if (Schema::hasColumn('conteudos', 'allow_download_professor')) {
        $payload['allow_download_professor'] = 1;
    }

    if ($existing) {
        DB::table('conteudos')->where('id', $existing->id)->update($payload);
        return (int) $existing->id;
    }

    $payload['created_at'] = now();
    return (int) DB::table('conteudos')->insertGetId($payload);
}

$MEMO = 'Também serve como memorização: tente acertar na sua memória ou pensamento o que representa esta ferramenta ou atalho no CorelDRAW antes de virar. Ao virar, veja se você acertou ou errou, e mentalize onde precisa melhorar.';

// 1. Upsert Curso
$courseTitle = 'CorelDRAW em Missão — Do Zero à Vetorização';
$existingCourse = DB::table('cursos')->where('titulo', $courseTitle)->first();
$coursePayload = [
    'titulo' => $courseTitle,
    'descricao' => 'Curso prático de design vetorial no CorelDRAW Graphics Suite (2021–2024, interface PT-BR). Aprenda da interface e formas geométricas até a vetorização profissional com Bézier, Ferramenta Forma, Aparar, Intersecção, Rastreio, Texto e fechamento para gráfica e web.',
    'categoria' => 'Design Grafico',
    'duracao_horas_min' => 20,
    'duracao_horas_max' => 30,
    'nivel_trilha' => 'trilha_completa',
    'capa_path' => 'cursos/capas/coreldraw-em-missao.svg',
    'matriz_path' => 'cursos/matrizes/curso-corel-matriz.pdf',
    'checklist_path' => 'cursos/checklists/curso-corel-checklist.pdf',
    'professor_id' => 12,
    'status' => 'ativo',
    'updated_at' => now(),
];

if ($existingCourse) {
    DB::table('cursos')->where('id', $existingCourse->id)->update($coursePayload);
    $cursoId = (int) $existingCourse->id;
} else {
    $coursePayload['created_at'] = now();
    $cursoId = (int) DB::table('cursos')->insertGetId($coursePayload);
}

// Matricular alunos ativos do curso modelo (se ainda nao matriculados)
foreach ([3, 11, 13] as $alunoId) {
    $userExists = DB::table('users')->where('id', $alunoId)->exists();
    if ($userExists) {
        $hasMat = DB::table('matriculas')->where('aluno_id', $alunoId)->where('curso_id', $cursoId)->exists();
        if (!$hasMat) {
            DB::table('matriculas')->insert([
                'aluno_id' => $alunoId,
                'curso_id' => $cursoId,
                'status' => 'ativo',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}

$PROVA_INTRO = "Prova objetiva do módulo.\n1 tentativa · 30 minutos · mínimo 70%.\nNão saia da página. Anti-fraude ativo (cópia, cola e troca de aba são monitoradas).\nIsto protege o seu aprendizado — como em processo seletivo real.";

// Helper to expand a base bank to 30 unique questions for Provas
function buildProva30(array $specific, array $corelBank): array
{
    $all = array_merge($specific, $corelBank);
    return array_slice($all, 0, 30);
}

$corelGeneralBank = [
    q_mcq('No CorelDRAW (2021–2024 PT-BR), qual a principal vantagem de um desenho vetorial sobre um bitmap?', ['Ocupa mais RAM', 'Pode ser ampliado infinitamente sem perder nitidez', 'Só funciona em 72 dpi', 'Não aceita cores'], 1),
    q_mcq('Qual tecla enquadra todos os objetos do desenho na tela?', ['F2', 'F4', 'F8', 'F12'], 1),
    q_mcq('Para aplicar cor de CONTORNO clicando na paleta de cores, usamos:', ['Botão esquerdo do mouse', 'Botão direito do mouse', 'Duplo clique com o botão do meio', 'Alt + Enter'], 1),
    q_mcq('Para aplicar cor de PREENCHIMENTO clicando na paleta de cores, usamos:', ['Botão esquerdo do mouse', 'Botão direito do mouse', 'Ctrl + clique direito', 'Scroll'], 0),
    q_mcq('Para remover o preenchimento ou contorno na paleta de cores, clicamos no ícone:', ['Lixeira', 'X (Sem cor) no topo da paleta', 'Estrela', 'Lupa'], 1),
    q_mcq('Qual atalho importa uma imagem bitmap para dentro do documento?', ['Ctrl+E', 'Ctrl+I', 'Ctrl+Q', 'Ctrl+D'], 1),
    q_mcq('Qual atalho duplica o objeto selecionado?', ['Ctrl+D', 'Ctrl+B', 'Ctrl+K', 'Ctrl+G'], 0),
    q_mcq('Qual atalho ativa a Ferramenta Forma para editar nós?', ['F4', 'F6', 'F8', 'F10'], 3),
    q_mcq('Qual tecla cria um círculo perfeito ao arrastar com a Ferramenta Elipse?', ['Alt', 'Ctrl', 'Tab', 'Esc'], 1),
    q_mcq('Para enviar um objeto selecionado um nível para trás na ordem de camadas:', ['Ctrl+PageDown', 'Ctrl+PageUp', 'Shift+Delete', 'Alt+F4'], 0),
    q_mcq('Para bloquear uma imagem de referência e evitar que ela se mova:', ['Botão direito > Bloquear', 'Menu Texto > Bloquear', 'F4', 'Ctrl+I'], 0),
    q_mcq('Qual ferramenta desenha linhas e curvas ponto a ponto com alta precisão?', ['Borracha', 'Bézier', 'Conta-gotas', 'Zoom'], 1),
    q_mcq('Na Ferramenta Forma (F10), dar duplo clique em um nó existente:', ['Exclui o nó', 'Duplica o documento', 'Exporta PDF', 'Muda para RGB'], 0),
    q_mcq('Na Ferramenta Forma (F10), dar duplo clique sobre uma linha/segmento:', ['Adiciona um novo nó', 'Apaga o objeto inteiro', 'Abre o PowerTRACE', 'Salva o arquivo'], 0),
    q_mcq('Qual operação booleana usa um objeto sobreposto como "faca" para recortar outro?', ['Soldar', 'Aparar (Trim)', 'Agrupar', 'Bloquear'], 1),
    q_mcq('Qual operação cria um novo objeto apenas com a área comum de sobreposição?', ['Aparar', 'Intersecção', 'Excluir', 'Desagrupar'], 1),
    q_mcq('Qual tecla mantemos pressionada para selecionar múltiplos objetos para Aparar/Intersecção?', ['Shift', 'CapsLock', 'Esc', 'F1'], 0),
    q_mcq('Qual ferramenta captura a cor exata de um objeto ou bitmap na tela?', ['Mão Livre', 'Conta-gotas de Cor', 'Polígono', 'Espiral'], 1),
    q_mcq('Qual atalho ativa a Ferramenta Texto?', ['F4', 'F6', 'F8', 'F10'], 2),
    q_mcq('Qual atalho converte objetos ou textos em curvas editáveis?', ['Ctrl+Q', 'Ctrl+I', 'Ctrl+E', 'Ctrl+S'], 0),
    q_mcq('Qual modelo de cor é padrão para impressão gráfica profissional?', ['RGB', 'CMYK', 'HEX', 'HSB'], 1),
    q_mcq('Qual modelo de cor é padrão para telas, web e redes sociais?', ['CMYK', 'Pantone', 'RGB', 'Grayscale'], 2),
    q_mcq('Qual atalho abre a janela de Exportar (PNG, JPG, SVG)?', ['Ctrl+E', 'Ctrl+I', 'Ctrl+P', 'Ctrl+N'], 0),
    q_mcq('A extensão nativa dos arquivos editáveis do CorelDRAW é:', ['.psd', '.ai', '.cdr', '.svg'], 2),
    q_mcq('O recurso que converte automaticamente um bitmap em vetor editável chama-se:', ['PowerTRACE', 'AutoSave', 'Mesh Fill', 'PageDown'], 0),
];

$modulesData = [
    [
        'ordem' => 1,
        'titulo' => '01 · [Basico] Apresentação, Interface e Visão Geral do CorelDRAW',
        'desc' => 'Interface do CorelDRAW 2021–2024 (PT-BR), Vetor vs Bitmap e demonstração prática.',
        'resumo' => "Missão 1 — Apresentação, Interface e Visão Geral (CorelDRAW 2021–2024 PT-BR)\n\nNesta aula introdutória você conhece a interface moderna do CorelDRAW em Português, a Caixa de Ferramentas à esquerda, a Barra de Propriedades no topo e a Paleta de Cores à direita, além de acompanhar uma demonstração prática de vetorização manual do cachorrinho (língua, focinho e olhos).\n\nChecklist:\n[ ] Identificar Caixa de Ferramentas, Barra de Propriedades e Paleta de Cores\n[ ] Entender a diferença entre Vetor (matemático) e Bitmap (pixels)\n[ ] Testar F4 para enquadrar o desenho na tela\n[ ] Assistir ao vídeo de demonstração prática (Aula 01)",
        'video' => 'https://www.youtube.com/embed/cwAiXvqFuxw',
        'video_desc' => 'Vídeo de demonstração prática do curso de CorelDRAW (versão 2021–2024 PT-BR), mostrando edição de língua, focinho e olhos com Forma e Seleção.',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('.cdr', 'Extensão nativa dos arquivos editáveis do CorelDRAW.', 'Formato de arquivo'),
            flip('Vetor', 'Gráfico baseado em equações matemáticas; amplia sem perder qualidade.', 'Conceito fundamental'),
            flip('Bitmap', 'Imagem formada por grade de pixels (JPG/PNG); perde nitidez ao ampliar.', 'Conceito fundamental'),
            flip('Caixa de Ferramentas', 'Barra vertical à esquerda com Seleção, Forma, Bézier, Zoom e Formas.', 'Interface PT-BR'),
            flip('Barra de Propriedades', 'Barra contextual superior que muda conforme a ferramenta ativa.', 'Interface PT-BR'),
            flip('Paleta de Cores', 'Barra lateral com amostras; clique esquerdo preenche, direito contorna.', 'Cores'),
            flip('F4', 'Enquadra todos os objetos da página na visualização.', 'Atalho de Zoom'),
            flip('Barra de Espaço', 'Alterna rapidamente entre a ferramenta atual e a Seleção.', 'Atalho'),
            flip('CorelDRAW 2021–2024', 'Geração moderna utilizada no curso, com interface em Português PT-BR.', 'Versão do curso'),
            flip('Sem título-1.cdr', 'Documento padrão recém-criado antes do primeiro salvamento.', 'Área de trabalho'),
        ],
        'quiz' => quizPack('Quiz · Apresentação e Interface do CorelDRAW', [
            q_mcq('Qual versão/interface do CorelDRAW é utilizada nas aulas deste curso?', ['CorelDRAW 9 em inglês', 'CorelDRAW Graphics Suite 2021–2024 em Português (PT-BR)', 'Corel Photo-Paint apenas', 'CorelDRAW 4 DOS'], 1),
            q_mcq('Na demonstração da Aula 01, qual trabalho prático é exibido na tela?', ['Planilha financeira', 'Vetorização manual de um cachorrinho cartoon', 'Edição de vídeo 4K', 'Modelagem 3D CAD'], 1),
            q_mcq('Qual a principal característica de uma arte vetorial?', ['Perde qualidade ao dar zoom', 'É formada por curvas matemáticas escaláveis sem serrilhado', 'Só pode ser salva em JPG', 'Não possui contornos'], 1),
            q_mcq('Qual barra muda dinamicamente conforme a ferramenta selecionada?', ['Barra de Tarefas do Windows', 'Barra de Propriedades', 'Barra de Status apenas', 'Relógio do sistema'], 1),
            q_input('Digite a extensão padrão dos arquivos editáveis do CorelDRAW (com ponto):', '.cdr'),
            q_mcq('Qual tecla enquadra todos os objetos do projeto na tela?', ['F4', 'F1', 'F12', 'Delete'], 0),
            q_match('Associe cada elemento da interface à sua função.', [
                ['Caixa de Ferramentas', 'Selecionar, desenhar e editar objetos'],
                ['Paleta de Cores', 'Aplicar preenchimento e contorno'],
                ['Barra de Propriedades', 'Opções contextuais da ferramenta'],
                ['F4', 'Zoom enquadrando todo o desenho'],
            ]),
            q_mcq('Ao clicar com o botão ESQUERDO em uma cor da paleta, aplicamos:', ['Contorno', 'Preenchimento', 'Zoom', 'Exclusão'], 1),
            q_mcq('Ao clicar com o botão DIREITO em uma cor da paleta, aplicamos:', ['Contorno', 'Preenchimento', 'Duplicação', 'Bloqueio'], 0),
            q_mcq('Um arquivo PNG ou JPG importado para referência é um:', ['Vetor puro', 'Bitmap (pixels)', 'Arquivo de fonte', 'Script PHP'], 1),
        ], 'Módulo 1 concluído! Você domina a interface do CorelDRAW 2021–2024.'),
        'prova' => provaPack('Prova · Módulo 1 — Interface e Fundamentos', buildProva30([
            q_input('Digite o atalho de teclado que enquadra todos os objetos na tela:', 'F4'),
            q_input('Digite a extensão padrão de um projeto editável do CorelDRAW (ex: .cdr):', '.cdr'),
            q_mcq('No vídeo da Aula 01, quais partes do cachorrinho são ajustadas com a ferramenta Forma?', ['Rodas e pneus', 'Língua, boca, focinho e olhos', 'Texto 3D', 'Tabela de preços'], 1),
            q_mcq('Qual a diferença entre clique esquerdo e clique direito na paleta de cores?', ['Esquerdo contorna e direito preenche', 'Esquerdo preenche e direito contorna', 'Ambos apagam o objeto', 'Não há diferença'], 1),
            q_mcq('Para alternar rapidamente para a ferramenta Seleção usando o teclado:', ['Barra de Espaço', 'Backspace', 'Insert', 'Pause'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 1 concluída com sucesso!'),
    ],
    [
        'ordem' => 2,
        'titulo' => '02 · [Basico] Formas Geométricas, Atalhos e Impressão em Mosaico',
        'desc' => 'Retângulo, Elipse, Polígono, Estrela, Ctrl/Shift e impressão em formato mosaico.',
        'resumo' => "Missão 2 — Formas Geométricas, Atalhos e Impressão em Mosaico\n\nAntes de vetorizar personagens complexos, dominamos as formas básicas (Retângulo F6, Elipse F7, Polígono Y, Estrela, Espiral), restrições com Ctrl e Shift, duplicação com Ctrl+D e o conceito de impressão em mosaico para artes maiores que uma folha A4.\n\nChecklist:\n[ ] Criar quadrados e círculos perfeitos segurando Ctrl\n[ ] Testar duplicação rápida com Ctrl+D\n[ ] Explorar Polígono, Estrela e Espiral\n[ ] Entender como dividir uma arte grande em mosaico A4",
        'video' => null,
        'video_desc' => '',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('F6', 'Ativa a ferramenta Retângulo.', 'Atalho de ferramenta'),
            flip('F7', 'Ativa a ferramenta Elipse (círculos e ovais).', 'Atalho de ferramenta'),
            flip('Y', 'Ativa a ferramenta Polígono.', 'Atalho de ferramenta'),
            flip('Ctrl + Arrastar', 'Restringe a proporção (quadrado ou círculo perfeito).', 'Modificador'),
            flip('Shift + Arrastar', 'Desenha a forma a partir do ponto central.', 'Modificador'),
            flip('Ctrl+D', 'Duplica o objeto selecionado imediatamente.', 'Atalho de edição'),
            flip('Estrela / Espiral', 'Formas paramétricas ajustáveis na Barra de Propriedades.', 'Ferramentas de forma'),
            flip('Impressão em Mosaico', 'Divide uma arte maior que A4 em várias folhas alinhadas.', 'Impressão'),
            flip('P', 'Centraliza o objeto selecionado no centro da página.', 'Atalho de alinhamento'),
            flip('Z', 'Ativa a ferramenta Zoom para aproximar ou afastar.', 'Atalho de visualização'),
        ],
        'quiz' => quizPack('Quiz · Formas Geométricas e Mosaico', [
            q_mcq('Qual tecla restringe a Elipse (F7) para formar um círculo perfeito?', ['Shift', 'Ctrl', 'Alt', 'Tab'], 1),
            q_mcq('Qual atalho duplica o objeto selecionado no CorelDRAW?', ['Ctrl+D', 'Ctrl+W', 'Ctrl+Q', 'Ctrl+I'], 0),
            q_mcq('Para imprimir uma arte bem maior que uma folha A4 usando impressora comum, usamos:', ['Formato Mosaico (Ladrilho)', 'Modo Rascunho apenas', 'Exportar para MP3', 'Bloqueio de camada'], 0),
            q_input('Digite o atalho da ferramenta Elipse (apenas tecla, ex: F7):', 'F7'),
            q_input('Digite o atalho da ferramenta Retângulo (apenas tecla):', 'F6'),
            q_mcq('Segurar Shift ao desenhar um retângulo faz com que ele cresça:', ['Apenas para baixo', 'A partir do centro', 'Em 3D', 'Sem contorno'], 1),
            q_match('Associe o atalho à sua função no CorelDRAW.', [
                ['F6', 'Retângulo'],
                ['F7', 'Elipse'],
                ['Ctrl+D', 'Duplicar'],
                ['P', 'Centralizar na página'],
            ]),
            q_mcq('Onde ajustamos o número de lados de um Polígono ou pontas de uma Estrela?', ['Barra de Propriedades', 'Menu Ajuda', 'Lixeira', 'Paleta CMYK'], 0),
            q_mcq('Qual tecla centraliza rapidamente um objeto no meio da página?', ['P', 'C', 'M', 'X'], 0),
            q_mcq('Qual ferramenta permite desenhar círculos, ovais e arcos?', ['Elipse', 'Bézier', 'Conta-gotas', 'Borracha'], 0),
        ], 'Boa! Formas geométricas e atalhos essenciais dominados.'),
        'prova' => null,
    ],
    [
        'ordem' => 3,
        'titulo' => '03 · [Basico] Caixa de Ferramentas, Importação (Ctrl+I) e Bézier',
        'desc' => 'Ferramentas principais, importar e bloquear imagem, e início da vetorização do cachorrinho.',
        'resumo' => "Missão 3 — Caixa de Ferramentas, Importação e Início da Vetorização com Bézier\n\nBaseada diretamente na Aula 03 do curso: recapitulamos as ferramentas da barra lateral (Seleção, Forma, Borracha, Zoom, Bézier, Linha de 2 pontos, B-spline, Retângulo, Elipse, Polígono, Estrela, Espiral, Texto, Dimensão, Conector, Contorno/Sombra, Transparência), importamos a imagem do cachorrinho com Ctrl+I, bloqueamos a referência (botão direito > Bloquear) e iniciamos a vetorização dos olhos e do contorno externo com Bézier.\n\nChecklist:\n[ ] Importar a imagem do cachorrinho com Arquivo > Importar (Ctrl+I)\n[ ] Bloquear a imagem com botão direito > Bloquear\n[ ] Criar os olhos com Elipse (Ctrl) e duplicar (Ctrl+D)\n[ ] Contornar com Bézier e fechar o caminho para converter em curvas",
        'video' => 'https://www.youtube.com/embed/3-4c5fbFfRs',
        'video_desc' => 'Aula 03 completa: Caixa de ferramentas, impressão em mosaico, Ctrl+I, Bloquear imagem e início da vetorização do cachorrinho com Bézier.',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('Ctrl+I', 'Arquivo > Importar: traz imagens de referência para o documento.', 'Atalho de importação'),
            flip('Botão Direito > Bloquear', 'Impede que a imagem de referência se mova ao desenhar por cima.', 'Organização'),
            flip('Ferramenta Bézier', 'Principal ferramenta para vetorizar contornos ponto a ponto.', 'Vetorização'),
            flip('Linha de 2 Pontos / B-spline', 'Ferramentas irmãs da Bézier para segmentos e curvas suaves.', 'Desenho'),
            flip('Contorno / Sombra', 'Grupo de ferramentas para efeitos de sombra e deslocamento.', 'Efeitos'),
            flip('Transparência', 'Aplica transparência uniforme ou gradiente em objetos.', 'Efeitos'),
            flip('Sem preenchimento', 'Botão esquerdo no X da paleta deixa o vetor transparente por dentro.', 'Paleta de Cores'),
            flip('Fechar caminho', 'Clicar no primeiro nó criado pela Bézier fecha o objeto para colorir.', 'Vetorização'),
            flip('Ctrl+PageDown', 'Recua o objeto selecionado para trás de outro objeto.', 'Camadas'),
            flip('Duplo clique no nó', 'Na ferramenta Forma, cria ou remove um nó dependendo do contexto.', 'Edição de nós'),
        ],
        'quiz' => quizPack('Quiz · Aula 03 — Importação, Bloqueio e Bézier', [
            q_mcq('Na Aula 03, qual atalho é usado para importar a imagem do cachorrinho?', ['Ctrl+E', 'Ctrl+I', 'Ctrl+O', 'Ctrl+D'], 1),
            q_mcq('Por que devemos clicar com o botão direito > Bloquear na imagem importada?', ['Para aumentar a resolução', 'Para ela não sair do lugar enquanto vetorizamos por cima', 'Para converter em CMYK', 'Para apagar o fundo'], 1),
            q_mcq('Qual ferramenta foi usada na Aula 03 para contornar a parte externa do olho e o rosto?', ['Borracha', 'Bézier', 'Conector', 'Dimensão angular'], 1),
            q_input('Qual atalho envia um objeto selecionado para trás de outro (ex: Ctrl+PageDown)?', 'Ctrl+PageDown'),
            q_mcq('Para desenhar apenas o contorno do olhinho sem preenchimento tampando a imagem:', ['Deixar preenchimento sem cor (X com botão esquerdo) e contorno colorido (botão direito)', 'Usar Borracha', 'Converter em bitmap', 'Aumentar o zoom'], 0),
            q_mcq('Na Aula 03, quais ferramentas o professor cita como pouco usadas no dia a dia da vetorização artística?', ['Seleção e Bézier', 'Dimensão angular e Conector', 'Zoom e Forma', 'Elipse e Retângulo'], 1),
            q_match('Associe a ação da Aula 03 ao comando correto.', [
                ['Importar imagem', 'Ctrl+I'],
                ['Travar imagem', 'Botão direito > Bloquear'],
                ['Duplicar bolinha do olho', 'Ctrl+D'],
                ['Enviar cor para trás', 'Ctrl+PageDown'],
            ]),
            q_mcq('Quando clicamos e arrastamos com a ferramenta Forma após selecionar todos os nós:', ['Podemos converter os segmentos em curva arredondada', 'Fechamos o CorelDRAW', 'Exportamos PNG', 'Mudamos a fonte'], 0),
            q_mcq('Por que o professor prefere não criar nós extras logo no início da Bézier?', ['Porque menos nós deixam a curva mais suave e evitam "bicos"', 'Porque o Corel só permite 3 nós', 'Porque apaga a cor', 'Porque trava o mouse'], 0),
            q_mcq('Como desbloquear a imagem de referência após terminar a vetorização?', ['Botão direito > Desbloquear', 'F4', 'Ctrl+D', 'Reiniciar o PC'], 0),
        ], 'Excelente! Você dominou os fundamentos da Aula 03.'),
        'prova' => provaPack('Prova · Módulo 3 — Ferramentas, Importação e Bézier', buildProva30([
            q_input('Qual atalho abre a janela de Importar imagem no CorelDRAW?', 'Ctrl+I'),
            q_mcq('Na Aula 03, ao desenhar o olho do cachorrinho, qual tecla é usada com a Elipse para fazer o círculo perfeito?', ['Ctrl', 'Esc', 'F1', 'Tab'], 0),
            q_mcq('O que acontece se você esquecer de fechar o caminho na ferramenta Bézier?', ['O objeto fica aberto e pode não receber preenchimento normalmente', 'O Corel apaga o arquivo', 'Vira texto', 'Abre o navegador'], 0),
            q_mcq('Qual ferramenta permite selecionar todos os nós de um objeto Bézier de uma vez?', ['Ferramenta Forma (F10)', 'Conta-gotas', 'Borracha', 'Zoom'], 0),
            q_mcq('Na Aula 03, qual tecla volta a visualização para enquadrar tudo no centro da tela?', ['F4', 'F2', 'F9', 'F11'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 3 concluída!'),
    ],
    [
        'ordem' => 4,
        'titulo' => '04 · [Basico] Ferramenta Forma (F10), Nós e Conversão em Curvas',
        'desc' => 'Edição de nós, conversão em curvas arredondadas e controle de alças Bézier.',
        'resumo' => "Missão 4 — Ferramenta Forma (F10), Nós e Conversão em Curvas\n\nA Ferramenta Forma (F10) é a parceira inseparável da Bézier. Aqui você aprofunda a manipulação de nós, conversão de linhas retas em curvas, uso de nós cúspides, suaves e simétricos e limpeza de imperfeições.\n\nChecklist:\n[ ] Selecionar nós individuais e em grupo com F10\n[ ] Converter linhas retas em curva pela Barra de Propriedades\n[ ] Ajustar curvatura arrastando diretamente o segmento ou as alças\n[ ] Remover nós desnecessários para eliminar pontas ('bicos')",
        'video' => null,
        'video_desc' => '',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('F10', 'Ativa a Ferramenta Forma para editar nós e curvas.', 'Atalho principal'),
            flip('Converter em Curva', 'Transforma um segmento reto em arco manipulável.', 'Barra de Propriedades'),
            flip('Converter em Linha', 'Transforma um segmento curvo em linha reta.', 'Barra de Propriedades'),
            flip('Nó Cúspide', 'Permite mover uma alça sem afetar a alça do lado oposto (cantos vivos).', 'Tipo de nó'),
            flip('Nó Suave', 'Mantém transição contínua e arredondada entre dois segmentos.', 'Tipo de nó'),
            flip('Nó Simétrico', 'Alças opostas mantêm exatamente o mesmo ângulo e comprimento.', 'Tipo de nó'),
            flip('Alças de Controle', 'Setas azuis/pontilhadas que definem direção e intensidade da curva.', 'Bézier'),
            flip('Duplo clique no nó', 'Remove o nó selecionado mantendo a curva o mais próxima possível.', 'Limpeza'),
            flip('Duplo clique na linha', 'Adiciona um novo nó exatamente no ponto clicado.', 'Edição'),
            flip('Marquee de nós', 'Arrastar com F10 seleciona vários nós simultaneamente.', 'Seleção'),
        ],
        'quiz' => quizPack('Quiz · Ferramenta Forma e Edição de Nós', [
            q_input('Qual tecla de função ativa a Ferramenta Forma?', 'F10'),
            q_mcq('Qual tipo de nó permite criar um canto vivo, movendo cada alça de forma independente?', ['Nó Simétrico', 'Nó Cúspide', 'Nó Bloqueado', 'Nó Bitmap'], 1),
            q_mcq('Para transformar uma linha reta traçada com Bézier em um arco suave, clicamos em:', ['Converter em Curva', 'Soldar', 'Exportar', 'Agrupar'], 0),
            q_mcq('Como adicionar um novo nó em um segmento com a Ferramenta Forma?', ['Duplo clique sobre a linha', 'Ctrl+E', 'Botão direito na paleta', 'F4'], 0),
            q_mcq('Como remover um nó indesejado que está causando um "bico" na curva?', ['Duplo clique no nó ou tecla Delete', 'Ctrl+D', 'F6', 'Ctrl+I'], 0),
            q_match('Associe o tipo de nó ao seu comportamento.', [
                ['Cúspide', 'Alças independentes (cantos vivos)'],
                ['Suave', 'Transição contínua entre segmentos'],
                ['Simétrico', 'Alças iguais dos dois lados'],
                ['F10', 'Ativa a Ferramenta Forma'],
            ]),
            q_mcq('Para converter vários segmentos retos em curvas de uma só vez:', ['Selecione todos os nós com F10 e clique em Converter em Curva', 'Use a Borracha', 'Pressione F4', 'Converta em Bitmap'], 0),
            q_mcq('Quanto menos nós bem posicionados uma curva tiver:', ['Mais suave e profissional tende a ficar o traçado', 'Pior fica o arquivo', 'Não aceita cor', 'Impede impressão'], 0),
            q_mcq('Ao arrastar diretamente o meio de um segmento já convertido em curva:', ['Ele se deforma acompanhando o movimento do mouse', 'O arquivo fecha', 'Muda a cor da página', 'Bloqueia o objeto'], 0),
            q_mcq('Para editar os nós de um retângulo criado com F6, antes precisamos:', ['Converter em Curvas (Ctrl+Q) ou usar Forma para arredondar cantos', 'Exportar como JPG', 'Aplicar PowerTRACE', 'Duplicar 3 vezes'], 0),
        ], 'Ótimo! Você domina a edição de nós com a Ferramenta Forma.'),
        'prova' => null,
    ],
    [
        'ordem' => 5,
        'titulo' => '05 · [Intermediario] Modelagem: Aparar (Trim), Intersecção e Cores',
        'desc' => 'Aparar e Intersecção com Shift, ajustes finos na boca/língua e preenchimento do cachorrinho.',
        'resumo' => "Missão 5 — Aparar (Trim), Intersecção e Preenchimento\n\nBaseada na Aula 05 (YouTube): avançamos na vetorização do cachorrinho ajustando nós com Zoom + Forma, criando/removendo nós com duplo clique e aplicando as operações booleanas de Aparar (Trim) e Intersecção com a tecla Shift para recortar perfeitamente língua, boca, olhos e rosto bege.\n\nChecklist:\n[ ] Ajustar nós da boca e língua com Forma (F10) e Zoom\n[ ] Selecionar objeto de corte + objeto destino segurando Shift\n[ ] Aplicar Aparar (Trim) e Intersecção na Barra de Propriedades\n[ ] Colorir língua, boca e base bege do rosto",
        'video' => 'https://www.youtube.com/embed/NiJrvVn3DsE',
        'video_desc' => 'Aula 05 completa: Ferramenta Forma, remoção de nós, Aparar, Intersecção com Shift e colorização das peças do cachorrinho.',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('Aparar (Trim)', 'Recorta a área do objeto de destino onde o objeto de origem se sobrepõe.', 'Modelagem'),
            flip('Intersecção', 'Cria um novo objeto exatamente na área comum entre duas formas.', 'Modelagem'),
            flip('Soldar', 'Funde dois ou mais objetos sobrepostos em uma única forma contínua.', 'Modelagem'),
            flip('Shift + Seleção', 'Seleciona múltiplos objetos para habilitar Aparar/Soldar/Intersecção.', 'Seleção múltipla'),
            flip('Ordem no Aparar', '1º objeto selecionado = faca (origem); 2º objeto = peça recortada (destino).', 'Regra de ouro'),
            flip('Barra de Propriedades (2+ objetos)', 'Exibe automaticamente os botões Soldar, Aparar e Intersecção.', 'Interface'),
            flip('Zoom + Forma', 'Aproximar bastante garante precisão cirúrgica ao posicionar nós.', 'Boas práticas'),
            flip('Recorte dos olhos no rosto', 'Seleciona o rosto bege + olho com Shift e aplica Aparar.', 'Aplicação prática'),
            flip('Língua e boca', 'Peças separadas por Aparar/Intersecção permitem cores diferentes.', 'Colorização'),
            flip('Quebrar curva / Separar', 'Permite isolar subcaminhos soltos quando necessário.', 'Edição avançada'),
        ],
        'quiz' => quizPack('Quiz · Aula 05 — Aparar, Intersecção e Cores', [
            q_mcq('Na Aula 05, qual tecla seguramos para selecionar o rosto bege e depois o olho para aparar?', ['Alt', 'Shift', 'Tab', 'Esc'], 1),
            q_mcq('O que faz o comando Aparar (Trim)?', ['Funde os objetos em um só', 'Remove do objeto de destino a área coberta pelo objeto de origem', 'Muda a cor para vermelho', 'Duplica o objeto'], 1),
            q_mcq('O que faz o comando Intersecção?', ['Apaga os dois objetos', 'Gera um novo objeto apenas com a região onde eles se sobrepõem', 'Bloqueia a camada', 'Centraliza na página'], 1),
            q_input('Digite o nome da operação booleana que recorta um objeto usando outro como molde (em português):', 'Aparar'),
            q_mcq('Quando selecionamos dois ou mais objetos com a ferramenta Seleção, onde aparecem Aparar e Intersecção?', ['Na Barra de Propriedades no topo', 'No relógio do Windows', 'Na ferramenta Borracha', 'No menu Ajuda'], 0),
            q_match('Associe a operação de modelagem ao resultado.', [
                ['Soldar', 'Une formas em uma única silhueta'],
                ['Aparar', 'Recorta um objeto usando outro'],
                ['Intersecção', 'Mantém apenas a área sobreposta'],
                ['Shift + Clique', 'Seleciona os objetos participantes'],
            ]),
            q_mcq('Na Aula 05, o professor destaca que aprender vetorização com Bézier, Forma e Aparar também ajuda em:', ['Apenas planilhas', 'Outros softwares de design e animação (Photoshop, Toon Boom, Blender)', 'Instalação de impressora', 'Configuração de roteador'], 1),
            q_mcq('Para criar a língua vermelha encaixada perfeitamente dentro da boca sem sobras:', ['Usamos Intersecção / Aparar', 'Desenhamos por cima sem fechar', 'Usamos texto F8', 'Exportamos em TXT'], 0),
            q_mcq('Ao dar dois cliques em dois nós próximos na ferramenta Forma na Aula 05, o objetivo era:', ['Isolar o trecho e remover o excesso sem deformar o resto', 'Fechar o programa', 'Aplicar sombra', 'Mudar para CMYK'], 0),
            q_mcq('Qual a ordem correta para aparar o olho no rosto bege?', ['Clicar no olho (origem), segurar Shift, clicar no rosto bege (destino) e Aparar', 'Clicar só no fundo', 'Pressionar F4', 'Exportar primeiro'], 0),
        ], 'Show! Aparar e Intersecção dominados na prática.'),
        'prova' => provaPack('Prova · Módulo 5 — Modelagem (Aparar e Intersecção)', buildProva30([
            q_input('Qual tecla seguramos ao clicar em dois objetos para habilitar Aparar/Intersecção?', 'Shift'),
            q_mcq('Na Aula 05, após desenhar a parte bege do rosto, por que aplicamos Aparar com os olhos?', ['Para vazar o espaço dos olhos corretamente na camada bege', 'Para apagar o arquivo', 'Para converter em JPG', 'Para mudar o tamanho da página'], 0),
            q_mcq('Se queremos manter apenas a área onde um círculo e um quadrado se cruzam, usamos:', ['Intersecção', 'Soldar', 'Bloquear', 'Zoom'], 0),
            q_mcq('Se queremos juntar duas peças da mesma cor em uma única forma contínua, usamos:', ['Soldar', 'Aparar', 'Excluir', 'F4'], 0),
            q_mcq('Na Aula 05, além de cópias exatas, o professor incentiva o aluno a:', ['Modificar cores e detalhes para criar artes autorais e portfólio', 'Nunca mudar as cores', 'Usar apenas 72 dpi', 'Não usar zoom'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 5 concluída com sucesso!'),
    ],
    [
        'ordem' => 6,
        'titulo' => '06 · [Intermediario] Acabamento Vetorial, Ordenação, Conta-gotas e Rabinho',
        'desc' => 'União de nós, aparagem dos olhos, Ctrl+PageDown, Conta-gotas e remoção de contornos.',
        'resumo' => "Missão 6 — Acabamento Vetorial, Ordenação, Conta-gotas e Rabinho\n\nBaseada na Aula 06 (YouTube): concluímos o cachorrinho unindo nós abertos na boca, arredondando com alças Bézier, aparando os dois olhos, ordenando peças com Ctrl+PageDown, capturando cores fiéis com o Conta-gotas, removendo os contornos (botão direito no X) e vetorizando o rabinho.\n\nChecklist:\n[ ] Unir nós abertos para permitir preenchimento sólido\n[ ] Aparar os dois olhinhos e ordenar camadas com Ctrl+PageDown\n[ ] Capturar cores com o Conta-gotas de Cor\n[ ] Remover contornos (botão direito no X) e vetorizar o rabinho",
        'video' => 'https://www.youtube.com/embed/YjGU2QDu8uw',
        'video_desc' => 'Aula 06 completa: União de nós abertos, alças, aparagem dos olhos, ordenação, Conta-gotas, remoção de contornos e rabinho do cachorrinho.',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('Unir Dois Nós', 'Conecta pontos finais abertos para fechar o caminho vetorial.', 'Ferramenta Forma'),
            flip('Conta-gotas de Cor', 'Copia a cor exata da imagem de referência e aplica no vetor.', 'Cores'),
            flip('Botão Direito no X', 'Remove o contorno de todos os objetos selecionados.', 'Acabamento'),
            flip('Ctrl+PageDown', 'Recua o objeto na pilha para revelar peças menores acima.', 'Ordenação'),
            flip('Cor temporária (Amarelo)', 'Usar cor contrastante ao traçar ajuda a enxergar sobre linhas pretas.', 'Dica de fluxo'),
            flip('Olho com brilho', 'Bolinha preta (íris) + bolinha branca (reflexo) sobre o fundo branco.', 'Ilustração'),
            flip('Alças Bézier', 'Ajustam a suavidade da boca e do rabinho sem criar nós extras.', 'Curvas'),
            flip('Rabinho + Corpo', 'Traçar com folga interna e aparar depois evita frestas entre peças.', 'Técnica'),
            flip('Vetor sem contorno', 'Deixa o desenho cartoon com cores vivas e acabamento limpo.', 'Estilo visual'),
            flip('Shift + Seleção múltipla', 'Permite remover o contorno de várias peças de uma única vez.', 'Produtividade'),
        ],
        'quiz' => quizPack('Quiz · Aula 06 — Acabamento, Conta-gotas e Ordenação', [
            q_mcq('Na Aula 06, quando duas pontas de uma linha Bézier não se fecharam, o que fazemos?', ['Unimos os dois nós para fechar o caminho', 'Apagamos o CorelDRAW', 'Exportamos em MP4', 'Usamos F8'], 0),
            q_mcq('Qual ferramenta foi usada na Aula 06 para pegar a cor exata da referência?', ['Borracha', 'Conta-gotas', 'Polígono', 'Espiral'], 1),
            q_mcq('Como removemos o contorno de um vetor para deixar apenas as cores vivas e limpas?', ['Botão direito no X (sem cor) da paleta', 'Botão esquerdo no X', 'Ctrl+I', 'F7'], 0),
            q_input('Qual atalho recua um objeto selecionado para trás de outro (ex: olho tampando brilho)?', 'Ctrl+PageDown'),
            q_mcq('Por que o professor usou contorno/linha amarela temporariamente ao desenhar o rabinho?', ['Para contrastar com a linha preta do desenho de referência', 'Porque o Corel só desenha em amarelo', 'Para diminuir o arquivo', 'Para ativar RGB'], 0),
            q_match('Associe a técnica da Aula 06 ao seu objetivo.', [
                ['Conta-gotas', 'Capturar cor fiel da referência'],
                ['Botão direito no X', 'Remover contorno dos vetores'],
                ['Ctrl+PageDown', 'Enviar peça para trás'],
                ['Unir nós', 'Fechar caminho aberto'],
            ]),
            q_mcq('Ao desenhar uma peça que encosta em outra maior (como o rabinho no corpo), uma boa técnica é:', ['Ultrapassar um pouco a borda e depois aparar com o corpo para não deixar frestas', 'Deixar um buraco entre eles', 'Usar apenas 72 dpi', 'Não preencher'], 0),
            q_mcq('Quais cores compõem a estrutura do olho vetorizado na Aula 06?', ['Apenas cinza', 'Branco de fundo, íris preta e bolinha branca de brilho', 'Somente contorno verde', 'Gradiente arco-íris'], 1),
            q_mcq('O que acontece visualmente ao tirar os contornos de um desenho bem vetorizado?', ['As cores ficam nítidas e o acabamento parece profissional', 'O arquivo é apagado', 'Vira bitmap', 'Perde a escala'], 0),
            q_mcq('Se um preenchimento não funciona em um objeto recém-desenhado com Bézier, a causa mais provável é:', ['O caminho ainda está com nós abertos', 'Falta memória RAM', 'O monitor está escuro', 'A paleta sumiu'], 0),
        ], 'Parabéns! Projeto Cachorrinho finalizado com acabamento limpo.'),
        'prova' => null,
    ],
    [
        'ordem' => 7,
        'titulo' => '07 · [Intermediario] Rastreio, Novo Projeto (Ursinho) e Ferramenta Texto',
        'desc' => 'Transição para o projeto Ursinho, importação de bitmap RGB e formatação de Texto.',
        'resumo' => "Missão 7 — Rastreio, Novo Projeto (Ursinho) e Ferramenta Texto\n\nBaseada no vídeo 'Curso de Corel - Aula 05 - OK.mp4' (reposicionado aqui como Aula 07 para manter a sequência lógica logo após o término do Cachorrinho na Aula 06 e antes do desenho completo do Ursinho na Aula 09). Aborda busca de referência (clipe do ursinho), importação de bitmap RGB 72 dpi, rastreio/vetorização e uso da Ferramenta Texto (F8) com 'Mudar maiúsculas/minúsculas'.\n\nChecklist:\n[ ] Buscar e importar bitmap RGB de referência do ursinho\n[ ] Comparar o projeto finalizado do Cãozinho com o novo arquivo do Ursinho\n[ ] Criar texto com a Ferramenta Texto (F8)\n[ ] Testar Texto > Mudar maiúsculas/minúsculas",
        'video' => 'https://drive.google.com/file/d/1MXTw185wPjeMC9kuqhuWq4pfnW6p_upk/preview',
        'video_desc' => 'Vídeo do Google Drive ("Aula 05 - OK"): transição do arquivo do Cãozinho para o Ursinho, importação RGB 72 dpi, rastreio e Ferramenta Texto (Mudar maiúsculas/minúsculas).',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('F8', 'Ativa a Ferramenta Texto.', 'Atalho de texto'),
            flip('Texto Artístico', 'Clique simples com F8; ideal para títulos, logos e palavras curtas.', 'Tipos de texto'),
            flip('Texto de Parágrafo', 'Clique e arraste com F8 formando uma caixa para blocos de texto.', 'Tipos de texto'),
            flip('Mudar maiúsculas/minúsculas', 'Menu Texto > altera entre MAIÚSCULAS, minúsculas e Título sem redigitar.', 'Formatação'),
            flip('Bitmap RGB (72 dpi)', 'Imagem padrão de internet usada como base para rastreio/vetorização.', 'Referência'),
            flip('Ctrl+Q em Texto', 'Converte letras em curvas vetoriais editáveis com a Ferramenta Forma.', 'Tipografia'),
            flip('Área externa à página', 'Espaço cinza/branco ao redor da folha útil para rascunhos e referências.', 'Fluxo de trabalho'),
            flip('Vetorizando um cãozinho.cdr', 'Projeto anterior finalizado antes de iniciar o Ursinho.', 'Continuidade'),
            flip('Rastreio', 'Processo de transformar uma imagem bitmap em formas vetoriais.', 'Conceito'),
            flip('Alinhar a', 'Recurso moderno do CorelDRAW 2021–2024 para alinhamento preciso.', 'Interface PT-BR'),
        ],
        'quiz' => quizPack('Quiz · Aula 07 — Rastreio, Ursinho e Ferramenta Texto', [
            q_mcq('Qual atalho ativa a Ferramenta Texto no CorelDRAW?', ['F4', 'F6', 'F8', 'F10'], 2),
            q_mcq('No vídeo, qual recurso do menu Texto altera a palavra "urso" entre maiúsculas e minúsculas sem redigitar?', ['Mudar maiúsculas/minúsculas', 'PowerTRACE', 'Aparar', 'Soldar'], 0),
            q_mcq('Ao clicar apenas uma vez na tela com a Ferramenta Texto (F8), criamos:', ['Texto Artístico', 'Tabela', 'Bitmap 72 dpi', 'Espiral'], 0),
            q_input('Digite o atalho da Ferramenta Texto:', 'F8'),
            q_mcq('Quando baixamos um clipart da internet para vetorizar, ele geralmente chega como:', ['Bitmap RGB (ex: 72 dpi)', 'Arquivo .cdr com camadas', 'Vetor puro CMYK', 'Planilha CSV'], 0),
            q_match('Associe o tipo/comando de texto à sua função.', [
                ['F8 + Clique simples', 'Texto Artístico'],
                ['F8 + Arraste', 'Texto de Parágrafo'],
                ['Mudar maiúsculas/minúsculas', 'Alternar caixa do texto'],
                ['Ctrl+Q', 'Converter texto em curvas'],
            ]),
            q_mcq('Por que o vídeo "Aula 05 - OK" foi organizado como Módulo 07 neste curso?', ['Porque faz a transição entre o fim do Cãozinho (Aula 06) e o desenho do Ursinho (Aula 09)', 'Por acaso', 'Porque não usa CorelDRAW', 'Porque é sobre PHP'], 0),
            q_mcq('Posso manter referências ou cópias fora da área da página de impressão?', ['Sim, a área externa funciona como mesa de trabalho auxiliar', 'Não, o Corel apaga tudo fora da página', 'Só em inglês', 'Apenas com senha'], 0),
            q_mcq('Qual a vantagem de converter um texto em curvas (Ctrl+Q) antes de enviar para gráfica?', ['Evita problemas caso a gráfica não tenha a fonte instalada', 'Diminui a qualidade', 'Transforma em áudio', 'Remove todas as cores'], 0),
            q_mcq('Para criar um texto longo em colunas para um panfleto, usamos:', ['Texto de Parágrafo (arrastando uma caixa)', 'Bézier', 'Conta-gotas', 'Borracha'], 0),
        ], 'Muito bem! Rastreio e Ferramenta Texto dominados.'),
        'prova' => null,
    ],
    [
        'ordem' => 8,
        'titulo' => '08 · [Intermediario] PowerTRACE, Limpeza de Nós e Preparação de Clipart',
        'desc' => 'Vetorização automática com PowerTRACE vs manual, redução de nós e Gerenciador de Objetos.',
        'resumo' => "Missão 8 — PowerTRACE, Limpeza de Nós e Preparação de Clipart\n\nAntes de encarar o desenho detalhado do Ursinho no Módulo 09, entendemos quando usar o PowerTRACE (rastreio automático de bitmaps) versus vetorização manual com Bézier, como desagrupar peças rastreadas (Ctrl+U) e como usar 'Reduzir nós' para deixar curvas limpas.\n\nChecklist:\n[ ] Comparar Rastreio Rápido e Rastreio de Contorno (Logotipo Detalhado / Clipart)\n[ ] Desagrupar objetos rastreados com Ctrl+U e remover fundo branco\n[ ] Aplicar Reduzir Nós na Barra de Propriedades\n[ ] Organizar peças no Gerenciador de Objetos",
        'video' => null,
        'video_desc' => '',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('PowerTRACE', 'Ferramenta nativa que converte bitmaps em vetores automaticamente.', 'Vetorização automática'),
            flip('Rastreio de Contorno', 'Modo mais preciso (Logotipo, Logotipo Detalhado, Clipart).', 'PowerTRACE'),
            flip('Ctrl+U', 'Desagrupa objetos agrupados (essencial após o PowerTRACE).', 'Atalho'),
            flip('Ctrl+G', 'Agrupa múltiplos objetos selecionados em uma unidade.', 'Atalho'),
            flip('Reduzir Nós', 'Botão na Ferramenta Forma que simplifica curvas com excesso de pontos.', 'Limpeza vetorial'),
            flip('Excluir cor de fundo', 'Opção no PowerTRACE que já remove o fundo branco automaticamente.', 'Produtividade'),
            flip('Manual vs Automático', 'Logotipos simples/personagens limpos ficam melhores com Bézier manual.', 'Critério técnico'),
            flip('Gerenciador de Objetos', 'Janela de encaixe para visualizar camadas, grupos e bloqueios.', 'Organização'),
            flip('Suavidade', 'Controle do PowerTRACE que suaviza cantos serrilhados do bitmap.', 'Configuração'),
            flip('Detalhe', 'Controle do PowerTRACE que define quantos elementos pequenos preservar.', 'Configuração'),
        ],
        'quiz' => quizPack('Quiz · PowerTRACE e Limpeza de Nós', [
            q_mcq('Qual recurso do CorelDRAW converte bitmaps em vetores automaticamente?', ['PowerTRACE', 'PageDown', 'TextTool', 'MeshGrid'], 0),
            q_input('Qual atalho desagrupa objetos após um rastreio automático?', 'Ctrl+U'),
            q_input('Qual atalho agrupa vários objetos selecionados?', 'Ctrl+G'),
            q_mcq('Qual comando da Ferramenta Forma simplifica curvas com muitos pontos gerados pelo rastreio?', ['Reduzir nós', 'Aumentar DPI', 'Bloquear', 'Exportar'], 0),
            q_mcq('Quando a vetorização MANUAL com Bézier é preferível ao PowerTRACE?', ['Quando a imagem tem baixa resolução, gradientes ou precisa de curvas perfeitas e poucos nós', 'Nunca', 'Só em arquivos de texto', 'Apenas para imprimir em A4'], 0),
            q_match('Associe o recurso à sua função.', [
                ['PowerTRACE', 'Rastreio automático de bitmap'],
                ['Ctrl+U', 'Desagrupar objetos'],
                ['Ctrl+G', 'Agrupar objetos'],
                ['Reduzir nós', 'Limpar excesso de pontos na curva'],
            ]),
            q_mcq('No PowerTRACE, qual modo costuma preservar melhor ilustrações e cliparts coloridos?', ['Rastreio de Contorno > Clipart ou Logotipo Detalhado', 'Linha artística 1-bit apenas', 'Modo texto', 'Sem rastreio'], 0),
            q_mcq('Qual janela de encaixe mostra todas as camadas e objetos do documento em árvore?', ['Gerenciador de Objetos', 'Calculadora', 'Prompt de Comando', 'Navegador'], 0),
            q_mcq('Após aplicar PowerTRACE e clicar em OK, o vetor resultante normalmente vem:', ['Agrupado (precisa desagrupar com Ctrl+U para editar peças)', 'Bloqueado permanentemente', 'Em áudio', 'Sem nós'], 0),
            q_mcq('Remover o fundo branco diretamente nas opções do PowerTRACE:', ['Economiza tempo evitando ter que deletar peça por peça depois', 'Apaga o desenho todo', 'Muda para 3D', 'Desativa o mouse'], 0),
        ], 'Excelente! Você sabe escolher e limpar vetores com precisão.'),
        'prova' => null,
    ],
    [
        'ordem' => 9,
        'titulo' => '09 · [Avancado] Projeto Prático Completo: Desenhando o Ursinho',
        'desc' => 'Vetorização do Ursinho: olhos rotacionados com brilhos, patas com Reduzir Nós e orelhas.',
        'resumo' => "Missão 9 — Projeto Prático Completo: Desenhando o Ursinho\n\nBaseada na Aula 09 (Google Drive, 43 min): vetorizamos o Ursinho marrom sobre o bitmap de referência. Construímos os olhos com elipses rotacionadas e pontos brancos de brilho, contornamos patas e braços usando a Ferramenta Forma com 'Reduzir nós', e modelamos as orelhas combinando formas marrom e bege com recorte/intersecção.\n\nChecklist:\n[ ] Vetorizar os olhos do ursinho com elipses rotacionadas e brilhos\n[ ] Traçar patas/braços e aplicar Reduzir nós na Barra de Propriedades\n[ ] Modelar as orelhas com sobreposição marrom/bege e recorte/intersecção\n[ ] Conferir simetria, camadas e remoção de contornos",
        'video' => 'https://drive.google.com/file/d/1KlwjkOa2Lt_vPPHK7AKWnHHGzp24lLjF/preview',
        'video_desc' => 'Aula 09 completa (Google Drive): Vetorizando um ursinho — olhos com elipses rotacionadas e brilhos, patas com Reduzir nós e modelagem das orelhas.',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('Dois cliques no objeto', 'Exibe as alças curvas nos cantos para rotacionar (como nos olhos do ursinho).', 'Transformação'),
            flip('Brilho no olho', 'Círculos brancos sem contorno dão vida e expressão ao personagem.', 'Ilustração'),
            flip('Reduzir Nós (Forma)', 'Na Aula 09, suaviza o contorno orgânico das patas e braços do ursinho.', 'Otimização'),
            flip('Orelha em duas camadas', 'Forma externa marrom + parte interna bege recortada/sobreposta.', 'Modelagem'),
            flip('Vetorizando um ursinho.cdr', 'Arquivo de projeto dedicado ao segundo personagem do curso.', 'Projeto'),
            flip('Elipse rotacionada', 'Mais rápida e simétrica que Bézier para olhos ovais inclinados.', 'Produtividade'),
            flip('Curvas orgânicas', 'Exigem poucos nós suaves para evitar aspecto "amassado".', 'Vetorização'),
            flip('Recorte de orelha', 'Aparar ou Intersecção garante que o bege interno siga a borda exata.', 'Precisão'),
            flip('Camada de referência', 'Bitmap RGB mantido bloqueado por baixo durante todo o desenho.', 'Fluxo de trabalho'),
            flip('Consistência de estilo', 'Aplicar ou remover contornos de forma uniforme em todo o personagem.', 'Acabamento'),
        ],
        'quiz' => quizPack('Quiz · Aula 09 — Desenhando o Ursinho', [
            q_mcq('Na Aula 09, como fazemos aparecer as alças de rotação para inclinar os olhos elípticos do ursinho?', ['Dando um segundo clique no objeto já selecionado', 'Pressionando F4', 'Usando a Borracha', 'Apertando Ctrl+I'], 0),
            q_mcq('Qual recurso da Ferramenta Forma foi usado nas patas/braços do ursinho para deixar o traço mais limpo?', ['Reduzir nós', 'Texto em curvas', 'Exportar JPG', 'Impressão Mosaico'], 0),
            q_mcq('Para dar expressão e vida aos olhos do ursinho, o que é adicionado sobre a íris escura?', ['Pequenos círculos brancos de brilho sem contorno', 'Um quadrado verde', 'Texto artístico', 'Linha de dimensão'], 0),
            q_mcq('Como foi construída a orelha do ursinho na Aula 09?', ['Sobreposição da forma marrom externa com a parte interna bege recortada/modelada', 'Apenas com um triângulo reto', 'Com a ferramenta Espiral', 'Sem preenchimento'], 0),
            q_input('Qual tecla mantém o círculo de brilho do olho perfeitamente redondo ao desenhar com Elipse?', 'Ctrl'),
            q_match('Associe cada parte do ursinho à técnica usada na Aula 09.', [
                ['Olhos ovais inclinados', 'Elipse + rotação (2º clique)'],
                ['Brilho ocular', 'Círculos brancos sem contorno'],
                ['Patas e braços', 'Forma + Reduzir nós'],
                ['Orelha interna bege', 'Sobreposição + recorte/intersecção'],
            ]),
            q_mcq('Por que usar elipses rotacionadas para olhos em vez de traçar tudo na Bézier?', ['Garante simetria geométrica perfeita em segundos', 'Porque Bézier não faz curvas', 'Porque elipse não aceita cor', 'Para diminuir a tela'], 0),
            q_mcq('Se a parte bege da orelha sumir atrás da forma marrom maior, qual atalho traz ela para frente?', ['Ctrl+PageUp', 'Ctrl+PageDown', 'Ctrl+E', 'F6'], 0),
            q_mcq('Antes de finalizar o ursinho para portfólio, devemos:', ['Desbloquear/ocultar o bitmap de referência e conferir cores e contornos', 'Deixar o bitmap na frente do vetor', 'Converter tudo em texto', 'Apagar os olhos'], 0),
            q_mcq('A prática do Cachorrinho (Aulas 03–06) somada ao Ursinho (Aulas 07–09) consolida:', ['Vetorização completa de personagens, modelagem booleana e acabamento', 'Apenas instalação do Windows', 'Edição de planilhas', 'Programação SQL'], 0),
        ], 'Incrível! Você concluiu a vetorização completa do Ursinho!'),
        'prova' => provaPack('Prova · Módulo 9 — Projeto Avançado (Ursinho)', buildProva30([
            q_mcq('Na Aula 09, qual ferramenta é usada na Barra de Propriedades para limpar pontos extras nas patas do ursinho?', ['Reduzir nós', 'F6', 'Ctrl+I', 'Mudar maiúsculas/minúsculas'], 0),
            q_mcq('Como ativar rapidamente o modo de rotação de uma elipse já selecionada?', ['Clicar mais uma vez no centro do objeto selecionado', 'Apertar Delete', 'Pressionar F8', 'Botão direito na paleta'], 0),
            q_input('Qual atalho traz um objeto um nível para frente na ordem de camadas (ex: Ctrl+PageUp)?', 'Ctrl+PageUp'),
            q_mcq('Qual vantagem de construir a orelha do ursinho com duas formas modeladas (marrom + bege)?', ['Permite editar e colorir cada área com precisão vetorial limpa', 'Aumenta o serrilhado', 'Impede exportar PDF', 'Trava o CorelDRAW'], 0),
            q_mcq('Ao concluir a vetorização de um personagem sobre bitmap, o que fazemos com o bitmap original?', ['Desbloqueamos e ocultamos/removemos para deixar apenas o vetor puro', 'Deixamos por cima cobrindo o vetor', 'Duplicamos 10 vezes', 'Transformamos em fonte'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 9 concluída com sucesso!'),
    ],
    [
        'ordem' => 10,
        'titulo' => '10 · [Avancado] Exportação, Fechamento de Arquivo e Portfólio',
        'desc' => 'Preparação para gráfica (CMYK, sangria, Ctrl+Q, PDF) e web (RGB, PNG, SVG).',
        'resumo' => "Missão 10 — Exportação, Fechamento de Arquivo e Portfólio\n\nFechando a trilha de CorelDRAW 2021–2024: aprendemos a entregar nossos projetos (Cachorrinho, Ursinho e peças comerciais) corretamente tanto para impressão gráfica (CMYK, sangria, textos em curvas Ctrl+Q, Publicar em PDF) quanto para redes sociais e web (RGB, Exportar Ctrl+E em PNG com transparência ou SVG).\n\nChecklist:\n[ ] Converter textos em curvas (Ctrl+Q) antes de fechar para gráfica\n[ ] Conferir modo de cor (CMYK para impressão, RGB para telas)\n[ ] Exportar PNG com fundo transparente via Ctrl+E\n[ ] Publicar versão vetorial em PDF e concluir a Prova Final",
        'video' => null,
        'video_desc' => '',
        'ref' => 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm',
        'cards' => [
            flip('CMYK', 'Ciano, Magenta, Amarelo e Preto — padrão obrigatório para gráfica.', 'Modo de cor'),
            flip('RGB', 'Vermelho, Verde e Azul — padrão para telas, web e redes sociais.', 'Modo de cor'),
            flip('Ctrl+E', 'Abre a janela Exportar (PNG, JPG, SVG, etc.).', 'Atalho de exportação'),
            flip('PNG Transparente', 'Formato ideal para aplicar personagens vetoriais sobre outros fundos na web.', 'Exportação web'),
            flip('SVG', 'Formato vetorial padrão da web (ícones e ilustrações responsivas).', 'Exportação vetorial'),
            flip('Publicar em PDF', 'Gera PDF vetorial de alta fidelidade para gráfica ou visualização.', 'Impressão/Entrega'),
            flip('Ctrl+Q (Fechamento)', 'Converte todas as fontes em curvas para não faltar fonte na gráfica.', 'Fechamento de arquivo'),
            flip('Sangria (Bleed)', 'Margem extra (geralmente 3 mm) para evitar filetes brancos no corte gráfico.', 'Gráfica'),
            flip('300 dpi', 'Resolução recomendada ao rasterizar bitmaps para impressão.', 'Qualidade'),
            flip('Salvar .cdr', 'Sempre mantenha o arquivo mestre .cdr editável no seu portfólio.', 'Boas práticas'),
        ],
        'quiz' => quizPack('Quiz · Exportação e Fechamento de Arquivo', [
            q_mcq('Qual padrão de cores deve ser usado quando a arte vai para impressão em gráfica?', ['RGB', 'CMYK', 'HEX', 'HSV'], 1),
            q_input('Qual atalho exporta uma arte para PNG, JPG ou SVG no CorelDRAW?', 'Ctrl+E'),
            q_input('Qual atalho converte textos em curvas antes de enviar para a gráfica?', 'Ctrl+Q'),
            q_mcq('Para salvar um personagem vetorizado sem fundo branco (fundo transparente) para redes sociais, exportamos em:', ['PNG com transparência', 'TXT', 'BMP 1-bit', 'WAV'], 0),
            q_mcq('O que é sangria no fechamento de arquivo para gráfica?', ['Margem de segurança extra além da linha de corte', 'Erro de memória', 'Tipo de fonte', 'Filtro de cor'], 0),
            q_match('Associe o formato/conceito ao seu uso ideal.', [
                ['CMYK', 'Impressão gráfica'],
                ['RGB', 'Telas e redes sociais'],
                ['PNG', 'Imagem web com fundo transparente'],
                ['.cdr', 'Arquivo mestre editável do CorelDRAW'],
            ]),
            q_mcq('Por que devemos manter o arquivo .cdr original mesmo após exportar PDF e PNG?', ['Para poder editar nós, cores e tamanhos no futuro sem refazer do zero', 'Porque PNG não abre no navegador', 'Porque PDF apaga o HD', 'Não precisa manter'], 0),
            q_mcq('Qual formato exportado pelo CorelDRAW mantém natureza vetorial escalável diretamente em navegadores web?', ['SVG', 'JPG', 'GIF', 'BMP'], 0),
            q_mcq('Ao exportar um bitmap para impressão em alta qualidade, a resolução padrão recomendada é:', ['12 dpi', '72 dpi', '300 dpi', '10 dpi'], 2),
            q_mcq('Publicar em PDF no CorelDRAW permite:', ['Entregar arte vetorial pronta para impressão ou apresentação profissional', 'Desinstalar fontes', 'Criar vídeos', 'Compilar PHP'], 0),
        ], 'Parabéns! Você concluiu todos os módulos do curso de CorelDRAW!'),
        'prova' => provaPack('Prova Final · CorelDRAW em Missão (Módulo 10)', buildProva30([
            q_input('Qual atalho abre a janela Exportar (Ctrl+E)?', 'Ctrl+E'),
            q_input('Qual atalho converte textos em curvas no fechamento gráfico (Ctrl+Q)?', 'Ctrl+Q'),
            q_mcq('Para entregar o Ursinho e o Cachorrinho em fundo transparente para uso em posts e sites, qual formato escolhemos?', ['PNG com transparência', 'JPG', 'DOCX', 'MP3'], 0),
            q_mcq('Qual conjunto de 3 passos resume um bom fechamento para gráfica?', ['Converter textos em curvas, conferir CMYK e aplicar sangria', 'Usar RGB, 72 dpi e não salvar .cdr', 'Apagar contornos e fechar sem salvar', 'Exportar em GIF animado'], 0),
            q_mcq('Ao longo dos 10 módulos deste curso, você aprendeu a trabalhar em qual ambiente?', ['CorelDRAW Graphics Suite 2021–2024 (PT-BR)', 'Bloco de Notas', 'Excel apenas', 'AutoCAD 2000'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Parabéns!! Você concluiu a Prova Final do curso CorelDRAW em Missão!'),
    ],
];

foreach ($modulesData as $m) {
    $aulaId = upsertAula($cursoId, $m['ordem'], $m['titulo'], $m['desc']);
    $ord = 1;

    upsertConteudo($aulaId, 'Resumo da missão', 'texto', $m['resumo'], null, $m['desc'], $ord++, 0);

    if (!empty($m['video'])) {
        upsertConteudo($aulaId, 'Vídeo da aula', 'video', $m['video'], null, $m['video_desc'], $ord++, 0);
    }

    $pdfPath = sprintf('cursos/coreldraw/modulo-%02d.pdf', $m['ordem']);
    upsertConteudo($aulaId, 'Guia · ' . preg_replace('/^\d+\s*·\s*\[[^\]]+\]\s*/', '', $m['titulo']), 'pdf', null, $pdfPath, 'Material de apoio em PDF (CorelDRAW 2021–2024 PT-BR).', $ord++, 1);

    $deck = [
        'kind' => 'flip_deck',
        'titulo' => 'Cards · ' . preg_replace('/^\d+\s*·\s*\[[^\]]+\]\s*/', '', $m['titulo']),
        'hint' => 'Clique no card para virar.',
        'memo' => $MEMO,
        'cards' => $m['cards'],
    ];
    upsertConteudo($aulaId, $deck['titulo'], 'texto', json_encode($deck, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Baralho interativo de memorização.', $ord++, 0);

    upsertConteudo($aulaId, 'Referencia oficial', 'link', $m['ref'], null, 'Documentação oficial do CorelDRAW em Português (PT-BR).', $ord++, 0);

    upsertConteudo($aulaId, $m['quiz']['titulo'], 'quiz', json_encode($m['quiz'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Quiz interativo de fixação.', $ord++, 0);

    if (!empty($m['prova'])) {
        upsertConteudo($aulaId, $m['prova']['titulo'], 'prova', json_encode($m['prova'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Prova objetiva do módulo (anti-fraude ativo).', $ord++, 0);
    }
}

$totalAulas = DB::table('aulas')->where('curso_id', $cursoId)->count();
$totalConteudos = DB::table('conteudos')
    ->whereIn('aula_id', DB::table('aulas')->where('curso_id', $cursoId)->pluck('id'))
    ->count();

echo json_encode([
    'curso_id' => $cursoId,
    'titulo' => $courseTitle,
    'aulas' => $totalAulas,
    'conteudos' => $totalConteudos,
    'xp_maximo' => $totalConteudos * 10,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
