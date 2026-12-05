<?php

namespace App\Game\Drivers;

use App\Game\ConsoleUnclear;
use App\Game\Contracts\Console;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** The TrinityCore family's SOAP console (worldserver.conf: SOAP.Enabled, SOAP.IP, SOAP.Port; a GM account signs in). */
class SoapConsole implements Console
{
    public function __construct(private string $host, private int $port, private string $username, private string $password, private string $urn = 'urn:TC') {}

    public function run(string $command): string
    {
        $body = '<?xml version="1.0" encoding="utf-8"?>'
            .'<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="'.$this->urn.'">'
            .'<SOAP-ENV:Body><ns1:executeCommand><command>'.htmlspecialchars($command, ENT_XML1).'</command></ns1:executeCommand></SOAP-ENV:Body>'
            .'</SOAP-ENV:Envelope>';
        try {
            $response = Http::withBasicAuth($this->username, $this->password)->connectTimeout(3)->timeout(8)->withoutRedirecting()
                ->withBody($body, 'text/xml; charset=utf-8')->post("http://{$this->host}:{$this->port}/");
        } catch (ConnectionException $e) {
            // Never connected: nothing ran. Connected and then silence: the command may have run.
            $previous = $e->getPrevious();
            $context = $previous && method_exists($previous, 'getHandlerContext') ? (array) $previous->getHandlerContext() : [];
            if ((float) ($context['connect_time'] ?? 0) > 0 || (float) ($context['size_upload'] ?? 0) > 0) {
                throw new ConsoleUnclear(__('The game server took the command but did not answer in time.'));
            }
            throw new RuntimeException(__('The game server\'s console does not answer: :reason', ['reason' => $e->getMessage()]));
        } catch (Throwable $e) {
            throw new RuntimeException(__('The game server\'s console does not answer: :reason', ['reason' => $e->getMessage()]));
        }
        if ($response->status() === 401) {
            throw new RuntimeException(__('The game server refused the console login.'));
        }
        $text = $response->body();
        if (preg_match('#<result>(.*?)</result>#s', $text, $m)) {
            return trim(html_entity_decode($m[1], ENT_QUOTES | ENT_XML1));
        }
        if (preg_match('#<faultstring>(.*?)</faultstring>#s', $text, $m)) {
            throw new RuntimeException(trim(html_entity_decode($m[1], ENT_QUOTES | ENT_XML1)));
        }
        if ($response->successful()) {
            throw new ConsoleUnclear(__('The game server sent an answer the site does not understand.'));
        }
        throw new RuntimeException(__('The game server sent an answer the site does not understand.'));
    }
}
