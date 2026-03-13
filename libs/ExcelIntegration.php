<?php
declare(strict_types=1);

/**
 * Integracao com Microsoft Graph para atualizar planilha no OneDrive.
 *
 * Modo principal:
 * - Usa GRAPH_SHARE_LINK para resolver automaticamente drive/item.
 * - Se o link for de pasta: procura arquivo no padrao Caixa_YYYY.xlsx.
 * - Se o link for de arquivo: usa diretamente esse arquivo.
 */
class ExcelIntegration
{
    private ?string $accessToken = null;
    private ?array $shareContext = null;
    private array $fileCache = [];

    public function ativo(): bool
    {
        return count($this->camposFaltando()) === 0;
    }

    /**
     * Atualiza uma linha da aba mensal no Excel.
     */
    public function atualizarDia(array $payload): array
    {
        if (!$this->ativo()) {
            return [
                'ok' => true,
                'message' => 'Integracao Graph inativa: ' . implode(', ', $this->camposFaltando()),
            ];
        }

        try {
            $token = $this->obterToken();
            $arquivo = $this->resolverArquivoPorData((string)$payload['data_movimento'], $token);

            $nomeAba = (string)$payload['aba'];
            $dia = (int)$payload['dia'];
            $linha = $dia + 1;
            $range = sprintf('A%d:I%d', $linha, $linha);

            $valores = [[
                $dia,
                (float)$payload['dinheiro'],
                (float)$payload['deposito'],
                (float)$payload['pix'],
                (float)$payload['debito'],
                (float)$payload['credito'],
                (float)$payload['saida'],
                (float)$payload['total'],
                (string)$payload['descricao'],
            ]];

            $worksheet = rawurlencode($nomeAba);
            $url = sprintf(
                "https://graph.microsoft.com/v1.0/drives/%s/items/%s/workbook/worksheets/%s/range(address='%s')",
                rawurlencode($arquivo['drive_id']),
                rawurlencode($arquivo['item_id']),
                $worksheet,
                $range
            );

            return $this->requestJson('PATCH', $url, ['values' => $valores], $token);
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Endpoint de diagnostico.
     */
    public function diagnostico(string $dataMovimento): array
    {
        $faltando = $this->camposFaltando();
        if ($faltando) {
            return [
                'ok' => false,
                'message' => 'Integracao Graph nao ativa.',
                'faltando' => $faltando,
            ];
        }

        $token = $this->obterToken();
        $arquivo = $this->resolverArquivoPorData($dataMovimento, $token);

        return [
            'ok' => true,
            'message' => 'Configuracao Graph valida.',
            'arquivo_resolvido' => $arquivo,
        ];
    }

    private function camposFaltando(): array
    {
        $faltando = [];

        if (!GRAPH_ENABLED) {
            $faltando[] = 'GRAPH_ENABLED=1';
        }
        if (GRAPH_TENANT_ID === '') {
            $faltando[] = 'GRAPH_TENANT_ID';
        }
        if (GRAPH_CLIENT_ID === '') {
            $faltando[] = 'GRAPH_CLIENT_ID';
        }
        if (GRAPH_CLIENT_SECRET === '') {
            $faltando[] = 'GRAPH_CLIENT_SECRET';
        }

        $temLink = GRAPH_SHARE_LINK !== '';
        $temManual = GRAPH_DRIVE_ID !== '' && GRAPH_FILE_ITEM_ID !== '';
        if (!$temLink && !$temManual) {
            $faltando[] = 'GRAPH_SHARE_LINK (ou GRAPH_DRIVE_ID + GRAPH_FILE_ITEM_ID)';
        }

        return $faltando;
    }

    private function resolverArquivoPorData(string $dataMovimento, string $token): array
    {
        if (GRAPH_DRIVE_ID !== '' && GRAPH_FILE_ITEM_ID !== '') {
            return ['drive_id' => GRAPH_DRIVE_ID, 'item_id' => GRAPH_FILE_ITEM_ID, 'source' => 'manual'];
        }

        $ano = (new DateTimeImmutable($dataMovimento))->format('Y');
        if (isset($this->fileCache[$ano])) {
            return $this->fileCache[$ano];
        }

        $ctx = $this->resolverShareLink($token);

        if (!$ctx['is_folder']) {
            $resolved = [
                'drive_id' => $ctx['drive_id'],
                'item_id' => $ctx['item_id'],
                'source' => 'share-file',
                'name' => $ctx['name'],
            ];
            $this->fileCache[$ano] = $resolved;
            return $resolved;
        }

        $target = GRAPH_FILE_PREFIX . $ano . GRAPH_FILE_EXTENSION;
        $url = sprintf(
            'https://graph.microsoft.com/v1.0/drives/%s/items/%s/children?$select=id,name',
            rawurlencode($ctx['drive_id']),
            rawurlencode($ctx['item_id'])
        );

        $res = $this->requestJson('GET', $url, null, $token);
        if (!$res['ok']) {
            throw new RuntimeException('Falha ao listar arquivos da pasta compartilhada: ' . $res['message']);
        }

        $itens = $res['data']['value'] ?? [];
        foreach ($itens as $item) {
            if (strcasecmp((string)$item['name'], $target) === 0) {
                $resolved = [
                    'drive_id' => $ctx['drive_id'],
                    'item_id' => (string)$item['id'],
                    'source' => 'share-folder',
                    'name' => (string)$item['name'],
                ];
                $this->fileCache[$ano] = $resolved;
                return $resolved;
            }
        }

        throw new RuntimeException("Arquivo {$target} nao encontrado na pasta compartilhada.");
    }

    private function resolverShareLink(string $token): array
    {
        if ($this->shareContext !== null) {
            return $this->shareContext;
        }

        if (GRAPH_SHARE_LINK === '') {
            throw new RuntimeException('GRAPH_SHARE_LINK nao definido.');
        }

        $linkFinal = $this->expandirLinkSeNecessario(GRAPH_SHARE_LINK);
        $encoded = $this->encodeSharingUrl($linkFinal);

        $url = "https://graph.microsoft.com/v1.0/shares/{$encoded}/driveItem";
        $res = $this->requestJson('GET', $url, null, $token);

        if (!$res['ok']) {
            throw new RuntimeException('Falha ao resolver GRAPH_SHARE_LINK: ' . $res['message']);
        }

        $item = $res['data'] ?? [];
        $driveId = (string)($item['parentReference']['driveId'] ?? '');
        $itemId = (string)($item['id'] ?? '');

        if ($driveId === '' || $itemId === '') {
            throw new RuntimeException('DriveId/ItemId nao retornados para o link compartilhado.');
        }

        $this->shareContext = [
            'drive_id' => $driveId,
            'item_id' => $itemId,
            'name' => (string)($item['name'] ?? ''),
            'is_folder' => isset($item['folder']),
        ];

        return $this->shareContext;
    }

    private function obterToken(): string
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }

        $url = sprintf('https://login.microsoftonline.com/%s/oauth2/v2.0/token', GRAPH_TENANT_ID);
        $postFields = http_build_query([
            'client_id' => GRAPH_CLIENT_ID,
            'client_secret' => GRAPH_CLIENT_SECRET,
            'scope' => 'https://graph.microsoft.com/.default',
            'grant_type' => 'client_credentials',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_TIMEOUT => 20,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError !== '') {
            throw new RuntimeException('Falha de rede ao obter token Graph: ' . $curlError);
        }

        $data = json_decode((string)$response, true);
        if ($httpCode >= 400 || !isset($data['access_token'])) {
            throw new RuntimeException('Erro ao autenticar no Graph: ' . (string)$response);
        }

        $this->accessToken = (string)$data['access_token'];
        return $this->accessToken;
    }

    private function requestJson(string $method, string $url, ?array $payload, string $token): array
    {
        $headers = ['Authorization: Bearer ' . $token, 'Content-Type: application/json'];

        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 25,
        ];

        if ($payload !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($ch, $opts);

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError !== '') {
            return ['ok' => false, 'message' => 'Falha de rede no Graph: ' . $curlError];
        }

        $json = json_decode((string)$response, true);
        if ($httpCode >= 400) {
            return ['ok' => false, 'message' => 'HTTP ' . $httpCode . ' - ' . (string)$response, 'data' => $json];
        }

        return ['ok' => true, 'message' => 'OK', 'data' => $json];
    }

    private function encodeSharingUrl(string $url): string
    {
        $b64 = base64_encode($url);
        $safe = rtrim(strtr($b64, '+/', '-_'), '=');
        return 'u!' . $safe;
    }

    private function expandirLinkSeNecessario(string $url): string
    {
        if (stripos($url, '1drv.ms') === false) {
            return $url;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        curl_exec($ch);
        $finalUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        return $finalUrl !== '' ? $finalUrl : $url;
    }
}
