<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Exceptions\AiProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OpenAiCompatibleProvider implements AiProviderInterface
{
    public function __construct(
        protected ?string $apiKey = null,
        protected string $model = 'gpt-4o-mini',
        protected string $baseUrl = 'https://api.openai.com/v1',
        protected int $maxTokens = 1000,
        protected float $temperature = 0.2,
        protected int $timeout = 30,
    ) {
        $this->apiKey = $apiKey ?? config('ai.api_key');
        $this->model = config('ai.model', $this->model);
        $this->baseUrl = config('ai.base_url', $this->baseUrl);
        $this->maxTokens = (int) config('ai.max_tokens', $this->maxTokens);
        $this->temperature = (float) config('ai.temperature', $this->temperature);
        $this->timeout = (int) config('ai.timeout', $this->timeout);
    }

    /**
     * Send messages to OpenAI-compatible chat completions API.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function chat(array $messages): string
    {
        if (empty($this->apiKey)) {
            throw new AiProviderException('Fitur AI belum dikonfigurasi oleh administrator.');
        }

        $endpoint = rtrim($this->baseUrl, '/');
        if (! str_ends_with($endpoint, '/chat/completions')) {
            $endpoint .= '/chat/completions';
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->connectTimeout(5)
                ->timeout($this->timeout)
                ->post($endpoint, [
                    'model' => $this->model,
                    'messages' => $messages,
                    'max_tokens' => $this->maxTokens,
                    'temperature' => $this->temperature,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('AI provider connection timeout', [
                'model' => $this->model,
                'endpoint' => $endpoint,
            ]);

            throw new AiProviderException('Layanan asisten AI sedang mengalami kendala jaringan atau batas waktu (timeout). Silakan coba lagi.');
        } catch (Throwable $e) {
            Log::error('AI provider request failed', [
                'model' => $this->model,
                'error' => $e->getMessage(),
            ]);

            throw new AiProviderException('Layanan asisten AI sedang tidak dapat diakses saat ini.');
        }

        if ($response->failed()) {
            $status = $response->status();

            Log::warning('AI provider returned HTTP error', [
                'status' => $status,
                'model' => $this->model,
            ]);

            if ($status === 401 || $status === 403) {
                throw new AiProviderException('Autentikasi penyedia AI gagal. Silakan hubungi administrator.');
            }

            if ($status === 429) {
                throw new AiProviderException('Batas penggunaan kuota AI saat ini sedang penuh. Silakan coba kembali beberapa saat lagi.');
            }

            throw new AiProviderException('Terjadi kendala pada server penyedia AI. Silakan coba lagi nanti.');
        }

        $data = $response->json();
        $content = $data['choices'][0]['message']['content'] ?? null;

        if (empty($content) || ! is_string($content)) {
            throw new AiProviderException('Layanan AI tidak memberikan jawaban yang valid.');
        }

        return trim($content);
    }
}
