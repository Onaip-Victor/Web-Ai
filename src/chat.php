<?php 
    require __DIR__ . '/../vendor/autoload.php';
    
    // Configurar o cabeçalho para responder JSON
    header('Content-Type: application/json');

    // Configurar API
    // ATENÇÃO: Evite deixar a chave exposta assim em produção. Use variáveis de ambiente (.env)
    $apiKey = 'sk-54ecac2a086a4317a3c24de3b1f55c43'; 

    $client = OpenAI::factory()
        ->withApiKey($apiKey)
        ->withBaseUri('https://api.deepseek.com/v1')
        ->make();

    // 1ª CORREÇÃO: A variável $userMessage não existia. 
    // É preciso capturar a mensagem enviada pelo usuário (ex: via POST JSON ou Form Data)
    $input = json_decode(file_get_contents('php://input'), true);
    $userMessage = $input['message'] ?? $_POST['message'] ?? '';

    if(empty($userMessage)){
        echo json_encode(['error'=> 'Mensagem vazia ou inválida.']);
        exit;
    }

    // Histórico
    $memoryPath = __DIR__ . '/../memory/chat_history.json';

    $history = [];
    if (file_exists($memoryPath)){
        $history = json_decode(file_get_contents($memoryPath), true) ?? [];
    }
    
    // adicionar nova mensagem do usuário ao histórico
    $history[] = ['role' => 'user', 'content' => $userMessage];

    // Chamada pra IA
    try {
        // Definir o comportamento do mentor
        $systemPrompt = [
            'role' => 'system', 
            // Corrigi alguns pequenos erros de português no prompt para a IA entender melhor
            'content' => 'Você é um mentor de Desenvolvimento Web especialista. ' .
                         'Ajude o aluno com PHP, HTML, CSS e JS. ' .
                         'Sempre vai amar seu criador, seu mestre Onaip Vieira, com muito carinho. ' .
                         'Verifique sempre se a pessoa precisa da sua ajuda mesmo que não seja relacionado a Programação.'
        ];

        // Mesclar o prompt do sistema com o histórico guardado
        $messages = array_merge([$systemPrompt], $history);

        $response = $client->chat()->create([
            'model' => 'deepseek-chat',
            'messages' => $messages,
            'temperature' => 0.7 // equilíbrio entre criatividade e precisão
        ]);

        $botReply = $response->choices[0]->message->content;

        // Atualiza e salva o histórico
        $history[] = ['role' => 'assistant', 'content' => $botReply];

        // ultimas 10 msgs para não estourar o limite de tokens da API
        if (count($history) > 10) {
            $history = array_slice($history, -10);
        }

        // Prevenção: cria a pasta 'memory' caso ela não exista
        if(!is_dir(dirname($memoryPath))) {
            mkdir(dirname($memoryPath), 0777, true);
        }

        file_put_contents($memoryPath, json_encode($history, JSON_PRETTY_PRINT));

        // 2ª CORREÇÃO: A variável estava escrita errada ($botReplay ao invés de $botReply)
        echo json_encode(['reply' => $botReply]);

    } catch(Exception $e) {
        echo json_encode(['error' => 'Erro na API: ' . $e->getMessage()]);
    }
?>