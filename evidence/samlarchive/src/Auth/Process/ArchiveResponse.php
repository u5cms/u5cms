<?php
declare(strict_types=1);

namespace SimpleSAML\Module\samlarchive\Auth\Process;

use SimpleSAML\Auth;
use SimpleSAML\Error;
use SimpleSAML\Logger;
use Throwable;

/** Retain the original POST during validated processing by this service provider. */
class ArchiveResponse extends Auth\ProcessingFilter
{
    private string $cmsConfigFile;

    public function __construct(array &$config, $reserved)
    {
        parent::__construct($config, $reserved);
        $path = $config['cmsConfigFile'] ?? '';
        if (!is_string($path) || !str_starts_with($path, '/')) {
            throw new Error\Exception('Configure the absolute path to the private CMS configuration.');
        }
        $this->cmsConfigFile = $path;
    }

    public function process(array &$state): void
    {
        try {
            $settings = $this->siteConfiguration();
            if (!$settings['enabled']) return;
            $raw = $_POST['SAMLResponse'] ?? null;
            if (!is_string($raw) || $raw === '') throw new \RuntimeException('The original HTTP-POST response is unavailable.');
            $row = $this->buildRow($state, $raw);
            if (!$row['response_id'] || !$row['idp_entity_id'] || $row['authsource'] !== $settings['source']) {
                throw new \RuntimeException('The validated session does not identify the configured service provider.');
            }
            $db = new \mysqli(...$settings['connection']);
            try {
                $db->set_charset('utf8mb4');
                $fields = implode(', ', array_keys($row));
                $params = implode(', ', array_fill(0, count($row), '?'));
                $statement = $db->prepare("INSERT INTO saml_response_archive ($fields) VALUES ($params)");
                if (!$statement || !$statement->execute(array_values($row))) throw new \RuntimeException('Cannot write the SAML archive.');
            } finally {
                $db->close();
            }
        } catch (Throwable $error) {
            Logger::error('u5CMS could not archive the validated SAML response: '.get_class($error));
            throw new Error\Exception('Could not archive the SAML response. Login aborted.', 0, $error);
        }
    }

    private function siteConfiguration(): array
    {
        $directory = getcwd();
        try {
            if (!chdir(dirname($this->cmsConfigFile))) throw new \RuntimeException('Cannot open the CMS directory.');
            $u5IsSamlFilter = true;
            require $this->cmsConfigFile;
            return [
                'enabled' => !empty($u5EvidenceBox['enabled']),
                'source' => $u5samlsspauthsourcekey ?? null,
                'connection' => [$host ?? null, $username ?? null, $password ?? null, $db ?? null],
            ];
        } finally {
            chdir($directory);
        }
    }

    /**
     * @return array<string, string|null>
     */
    private function buildRow(array $state, string $raw): array
    {
        $spState = $state['saml:sp:State'] ?? [];
        $prevAuth = $spState['saml:sp:prevAuth'] ?? [];

        $nameId = $state['saml:sp:NameID'] ?? $spState['saml:sp:NameID'] ?? null;
        if (\is_object($nameId) && method_exists($nameId, 'getValue')) {
            $nameId = $nameId->getValue();
        }

        $authnInstant = $spState['saml:AuthnInstant'] ?? null;

        $attributes = json_encode(
            $state['Attributes'] ?? [],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        return [
            'received_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
            'authsource' => $this->str($spState['\SimpleSAML\Auth\Source.id'] ?? null),
            'sp_entity_id' => $this->str($state['Destination']['entityid'] ?? null),
            'idp_entity_id' => $this->str($state['saml:sp:IdP'] ?? $prevAuth['issuer'] ?? null),
            'response_id' => $this->str($prevAuth['id'] ?? null),
            'in_response_to' => $this->str($prevAuth['inResponseTo'] ?? null),
            'name_id' => $this->str($nameId),
            'session_index' => $this->str($state['saml:sp:SessionIndex'] ?? $spState['saml:sp:SessionIndex'] ?? null),
            'authn_instant' => \is_int($authnInstant) ? gmdate('Y-m-d H:i:s', $authnInstant) : null,
            'authn_context' => $this->str($spState['saml:sp:AuthnContext'] ?? null),
            'client_ip' => $this->str($_SERVER['REMOTE_ADDR'] ?? null),
            'user_agent' => \is_string($userAgent) ? mb_substr($userAgent, 0, 512) : null,
            'attributes_json' => $attributes,
            'saml_response_b64' => $raw,
            'saml_response_sha256' => hash('sha256', $raw),
        ];
    }


    private function str(mixed $value): ?string
    {
        return \is_scalar($value) ? (string) $value : null;
    }


}
