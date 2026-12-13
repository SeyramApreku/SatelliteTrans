<?php
// AI assistance ~10% · Student work ~90%. AI assisted with Paystack verification and refund error-handling edge cases; student authored the integration.
defined('ST_APP') || exit;
interface Gateway
{
    public function initialise(array $fields): array;
    public function verify(string $reference): array;
    public function refund(string $reference, ?int $amount = null): array;
}

// Only this adapter talks to Paystack. The application never receives card details.
final class Paystack implements Gateway
{
    public function __construct(private array $config) {}

    public function ready(): bool
    {
        $mode = $this->config['paystack_mode'];
        return in_array($mode,['test','live'],true) && function_exists('curl_init')
            && ($mode === 'test' || $this->config['environment'] === 'production')
            && str_starts_with($this->config['paystack_secret'], 'sk_' . $mode . '_');
    }

    private function api(string $path, ?array $fields = null): array
    {
        if (!$this->ready()) {
            throw new InputError('Online payment is unavailable. Please contact the team.');
        }
        $url = str_starts_with($path, 'https://') ? $path : 'https://api.paystack.co/transaction/' . $path;
        $client = curl_init($url);
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 18,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->config['paystack_secret'], 'Content-Type: application/json'],
        ]);
        if ($fields !== null) {
            curl_setopt($client, CURLOPT_POST, true);
            curl_setopt($client, CURLOPT_POSTFIELDS, json_encode($fields,JSON_THROW_ON_ERROR));
        }
        $body = curl_exec($client);
        $code = (int)curl_getinfo($client, CURLINFO_RESPONSE_CODE);
        $data = is_string($body) ? json_decode($body,true,512,JSON_BIGINT_AS_STRING) : null;
        if ($code < 200 || $code >= 300 || ($data['status'] ?? false) !== true || !is_array($data['data'] ?? null)) {
            error_log('Paystack unavailable. HTTP ' . $code . ', cURL ' . curl_errno($client));
            throw new InputError('We could not reach Paystack. Check status again before retrying.');
        }
        return $data['data'];
    }

    public function initialise(array $fields): array
    {
        return $this->api('initialize',$fields);
    }

    public function verify(string $reference): array
    {
        return $this->api('verify/' . rawurlencode($reference));
    }

    public function refund(string $reference, ?int $amount = null): array
    {
        $fields = ['transaction' => $reference];
        if ($amount !== null) {
            $fields['amount'] = (string)$amount;
        }
        return $this->api('https://api.paystack.co/refund', $fields);
    }

    public function signed(string $body, array $server): bool
    {
        $secret = $this->config['webhook_secret'];
        if ($secret === '') {
            return $this->ready() && hash_equals(hash_hmac('sha512',$body,$this->config['paystack_secret']),
                $server['HTTP_X_PAYSTACK_SIGNATURE'] ?? '');
        }
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $server['HTTP_PAYSTACK_SIGNATURE'] ?? '') as $part) {
            [$key,$value] = array_pad(explode('=',trim($part),2),2,'');
            if ($key === 't') {
                if (isset($timestamp) || !preg_match('/^[0-9]+$/D',$value)) {
                    return false;
                }
                $timestamp = $value;
            } elseif ($key === 'v1' && str_contains($value,':')) {
                $signatures[] = explode(':',$value,2)[1];
            }
        }
        if (!isset($timestamp) || abs(time() - (int)$timestamp) > 300) {
            return false;
        }
        $expected = hash_hmac('sha512',$timestamp . '.' . $body,$secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected,$signature)) {
                return true;
            }
        }
        return false;
    }
}
