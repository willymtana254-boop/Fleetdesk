<?php

namespace App\Services\Mpesa;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Real Safaricom Daraja calls. Used when MPESA_DRIVER=daraja. */
class DarajaGateway implements MpesaGateway
{
    private function base(): string
    {
        return config('mpesa.env') === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    private function token(): string
    {
        return Cache::remember('mpesa.token', 3000, function () {
            return Http::withBasicAuth(config('mpesa.consumer_key'), config('mpesa.consumer_secret'))
                ->get($this->base().'/oauth/v1/generate', ['grant_type' => 'client_credentials'])
                ->throw()
                ->json('access_token');
        });
    }

    private function post(string $path, array $body): array
    {
        return Http::withToken($this->token())
            ->post($this->base().$path, $body)
            ->throw()
            ->json();
    }

    /** Webhook URL for an event. Avoid the words "mpesa"/"safaricom" in it: Daraja rejects them. */
    public function hook(string $path): string
    {
        $root = rtrim((string) config('mpesa.callback_base_url'), '/');

        return $root.'/hooks/pay/'.config('mpesa.webhook_secret').'/'.$path;
    }

    private function wholeKes(int $cents): int
    {
        return max(1, (int) round($cents / 100)); // Daraja accepts whole shillings only
    }

    public function stkPush(string $phone, int $amountCents, string $accountRef, string $description): array
    {
        $shortcode = config('mpesa.shortcode');
        $timestamp = now('Africa/Nairobi')->format('YmdHis');
        $partyB = config('mpesa.transaction_type') === 'CustomerBuyGoodsOnline'
            ? (config('mpesa.till_number') ?: $shortcode)
            : $shortcode;

        return $this->post('/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $shortcode,
            'Password' => base64_encode($shortcode.config('mpesa.passkey').$timestamp),
            'Timestamp' => $timestamp,
            'TransactionType' => config('mpesa.transaction_type'),
            'Amount' => $this->wholeKes($amountCents),
            'PartyA' => $phone,
            'PartyB' => $partyB,
            'PhoneNumber' => $phone,
            'CallBackURL' => $this->hook('stk'),
            'AccountReference' => $accountRef,
            'TransactionDesc' => substr($description, 0, 13),
        ]);
    }

    public function b2c(string $phone, int $amountCents, string $remarks, string $occasion = ''): array
    {
        return $this->post('/mpesa/b2c/v1/paymentrequest', [
            'InitiatorName' => config('mpesa.initiator_name'),
            'SecurityCredential' => $this->securityCredential(),
            'CommandID' => 'BusinessPayment',
            'Amount' => $this->wholeKes($amountCents),
            'PartyA' => config('mpesa.shortcode'),
            'PartyB' => $phone,
            'Remarks' => $remarks,
            'QueueTimeOutURL' => $this->hook('b2c/timeout'),
            'ResultURL' => $this->hook('b2c/result'),
            'Occasion' => $occasion,
        ]);
    }

    /** Tell Safaricom where to send Paybill/Till payment notifications. Run once per shortcode. */
    public function registerUrls(): array
    {
        return $this->post('/mpesa/c2b/v2/registerurl', [
            'ShortCode' => config('mpesa.shortcode'),
            'ResponseType' => 'Completed',
            'ConfirmationURL' => $this->hook('c2b/confirmation'),
            'ValidationURL' => $this->hook('c2b/validation'),
        ]);
    }

    private function securityCredential(): string
    {
        $certPath = config('mpesa.cert_path');
        if (! is_file($certPath)) {
            throw new RuntimeException("M-Pesa certificate not found at {$certPath}");
        }

        openssl_public_encrypt(
            (string) config('mpesa.initiator_password'),
            $encrypted,
            file_get_contents($certPath),
            OPENSSL_PKCS1_PADDING
        );

        return base64_encode($encrypted);
    }
}
