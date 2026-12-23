<?php
declare(strict_types=1);

namespace Winglet\Core\Tests\Security\Auth\Jwt;

use OpenSSLAsymmetricKey;
use Psr\Log\NullLogger;
use Winglet\Core\Security\Auth\Jwt\JwksProvider;
use Winglet\Core\Security\Auth\Jwt\StandardJwtTokenService;
use Winglet\Core\Security\Auth\Jwt\TokenException;
use Winglet\Core\Support\Config;
use Winglet\Core\Tests\TestCase;

/**
 * Consumer fixture for Core's documented canonical JWT profile.
 * This is not a fixture exported by the PHP Identity service.
 */
final class CanonicalJwtConsumerFixtureTest extends TestCase
{
    public function testCanonicalUserClaimsAreProjectedWithoutRoleOrGroupAssumptions(): void
    {
        [$privateKey, $publicPem] = $this->keyPair();
        $service = $this->service($publicPem);
        $now = time();
        $token = $this->makeJwt($privateKey, [
            'iss' => 'https://identity.example.test',
            'iat' => $now,
            'exp' => $now + 300,
            'sub' => 'user-42',
            'identity_type' => 'user',
            'acr' => 'urn:winglet:acr:authenticated',
            'auth_time' => $now - 30,
            'sid' => '0199F0A0-4D42-7ABC-8DEF-0123456789AB',
            'session_version' => 3,
            'token_context' => 'global',
            'privileges' => ['credits.read'],
        ]);

        $auth = $service->parseAndValidate($token);

        self::assertTrue($auth->isAuthenticated());
        self::assertSame('canonical_v1', $auth->getTokenProfile());
        self::assertSame('user-42', $auth->getActorSubject());
        self::assertNull($auth->getCallerServiceSubject());
        self::assertNull($auth->getSessionId());
        self::assertSame('0199f0a0-4d42-7abc-8def-0123456789ab', $auth->getSessionSubject());
        self::assertSame(3, $auth->getSessionVersion());
        self::assertSame('global', $auth->getTenantContext());
        self::assertSame('Authenticated', $auth->getAssurance());
        self::assertSame(['credits.read'], $auth->getPrivileges());
        self::assertTrue($auth->hasPrivilege('credits.read'));
        self::assertFalse($auth->hasPrivilege('credits.write'));
        self::assertSame([], $auth->getGroups());
        self::assertNull($auth->getRoles());
    }

    public function testCanonicalProfileRejectsExpiredToken(): void
    {
        [$privateKey, $publicPem] = $this->keyPair();
        $service = $this->service($publicPem);
        $now = time();
        $token = $this->makeJwt($privateKey, [
            'iss' => 'https://identity.example.test',
            'iat' => $now - 600,
            'exp' => $now - 120,
            'sub' => 'user-42',
            'identity_type' => 'user',
            'acr' => 'urn:winglet:acr:authenticated',
            'auth_time' => $now - 900,
            'sid' => '0199F0A0-4D42-7ABC-8DEF-0123456789AB',
            'session_version' => 3,
            'token_context' => 'global',
            'privileges' => [],
        ]);

        $this->expectException(TokenException::class);
        $this->expectExceptionMessage('Token expired');
        $service->parseAndValidate($token);
    }

    public function testCanonicalMalformedPrivilegesRejectToken(): void
    {
        [$privateKey, $publicPem] = $this->keyPair();
        $service = $this->service($publicPem);
        $now = time();
        $token = $this->makeJwt($privateKey, [
            'iss' => 'https://identity.example.test',
            'iat' => $now,
            'exp' => $now + 300,
            'sub' => 'user-42',
            'identity_type' => 'user',
            'acr' => 'urn:winglet:acr:authenticated',
            'auth_time' => $now,
            'sid' => '0199F0A0-4D42-7ABC-8DEF-0123456789AB',
            'session_version' => 3,
            'token_context' => 'global',
            'privileges' => ['credits.read', 7],
        ]);

        $this->expectException(TokenException::class);
        $this->expectExceptionMessage('Invalid privileges');
        $service->parseAndValidate($token);
    }

    public function testCanonicalTenantContextRequiresPositiveTenantAndGlobalContextOmitsIt(): void
    {
        [$privateKey, $publicPem] = $this->keyPair();
        $service = $this->service($publicPem);
        $now = time();
        $tenantClaims = [
            'iss' => 'https://identity.example.test',
            'iat' => $now,
            'exp' => $now + 300,
            'sub' => 'user-42',
            'identity_type' => 'user',
            'acr' => 'urn:winglet:acr:authenticated',
            'auth_time' => $now,
            'sid' => '0199F0A0-4D42-7ABC-8DEF-0123456789AB',
            'session_version' => 3,
            'token_context' => 'tenant',
            'tenant_id' => 12,
            'privileges' => ['credits.read'],
        ];

        $tenant = $service->parseAndValidate($this->makeJwt($privateKey, $tenantClaims));
        self::assertSame('tenant', $tenant->getTenantContext());
        self::assertSame(12, $tenant->getTenantId());

        $tenantClaims['token_context'] = 'global';
        $this->expectException(TokenException::class);
        $this->expectExceptionMessage('Invalid tenant scope');
        $service->parseAndValidate($this->makeJwt($privateKey, $tenantClaims));
    }

    public function testCanonicalInvalidSignedProfilesFailBeforeCreatingContext(): void
    {
        [$privateKey, $publicPem] = $this->keyPair();
        $service = $this->service($publicPem);
        $now = time();
        $claims = [
            'iss' => 'https://identity.example.test', 'iat' => $now, 'exp' => $now + 300,
            'sub' => '42', 'sid' => '0199F0A0-4D42-7ABC-8DEF-0123456789AB',
            'session_version' => 1, 'token_context' => 'global',
            'acr' => 'urn:winglet:acr:authenticated', 'auth_time' => $now,
            'privileges' => ['credits.read', 'records.*'],
        ];
        $valid = $service->parseAndValidate($this->makeJwt($privateKey, $claims + ['nbf' => $now + 45]));
        self::assertSame('0199f0a0-4d42-7abc-8def-0123456789ab', $valid->getSessionSubject());
        self::assertTrue($valid->hasPrivilege('records.read'));
        self::assertFalse($valid->hasPrivilege('admin.write'));
        $invalid = [
            ['sid' => '00000000-0000-0000-0000-000000000000'], ['sid' => 'invalid'],
            ['sid' => '123'], ['sid' => 123], ['sid' => null], ['sid' => ''],
            ['sid' => ' 0199f0a0-4d42-7abc-8def-0123456789ab'],
            ['aud' => 'forbidden'], ['aud' => null], ['nbf' => $now + 180],
            ['nbf' => $now + 301], ['nbf' => '123'], ['nbf' => null],
            ['privileges' => ['credits.read', 1]], ['privileges' => ['credits.read', []]],
            ['privileges' => (object)[]], ['privileges' => (object)['0' => 'credits.read']],
            ['privileges' => 'credits.read'], ['privileges' => null],
            ['privileges' => ['*.read']], ['privileges' => ['records..read']],
            ['privileges' => ['records.*.read']], ['privileges' => ['']],
        ];
        foreach ($invalid as $index => $override) {
            $this->assertRejected($service, $this->makeJwt($privateKey, array_replace($claims, $override)), 'invalid profile ' . $index);
        }
        $missingSid = $claims;
        unset($missingSid['sid']);
        $this->assertRejected($service, $this->makeJwt($privateKey, $missingSid), 'missing human SID');
        $anonymous = $claims;
        unset($anonymous['sub'], $anonymous['acr'], $anonymous['auth_time']);
        self::assertNull($service->parseAndValidate($this->makeJwt($privateKey, $anonymous))->getActorSubject());
        unset($anonymous['sid']);
        $this->assertRejected($service, $this->makeJwt($privateKey, $anonymous), 'missing anonymous SID');
        $serviceClaims = $missingSid;
        unset($serviceClaims['acr'], $serviceClaims['auth_time']);
        $serviceClaims['identity_type'] = 'service';
        $serviceClaims['client_id'] = 'fixture-service';
        $serviceClaims['sub'] = 'fixture-service';
        self::assertSame('fixture-service', $service->parseAndValidate($this->makeJwt($privateKey, $serviceClaims))->getCallerServiceSubject());
        $this->assertRejected($service, $this->makeJwt($privateKey, $serviceClaims + ['sid' => null]), 'explicit null service SID');

        $raw = json_encode($claims, JSON_THROW_ON_ERROR);
        $duplicates = [
            '"sub":"42"', '"sub":"other"', '"s\\u0075b":"other"', '"SUB":"other"',
            '"sid":"0199f0a0-4d42-7abc-8def-0123456789ab"', '"privileges":[]',
            '"iss":"https://identity.example.test"', '"exp":4102444800',
            '"extension":{"a":1,"a":2}',
        ];
        foreach ($duplicates as $index => $duplicate) {
            $this->assertRejected($service, $this->signRaw($privateKey, substr($raw, 0, -1) . ',' . $duplicate . '}'), 'duplicate member ' . $index);
        }
        $validExtension = $claims + ['extension' => ['a' => 'literal "sub": text', 'b' => ['a' => 2]]];
        self::assertSame('42', $service->parseAndValidate($this->makeJwt($privateKey, $validExtension))->getActorSubject());
        $this->assertRejected($service, $this->signRaw($privateKey, $raw, '{"alg":"RS256","kid":"fixture-key","typ":"winglet+jwt","typ":"JWT"}'), 'ambiguous profile header');
    }

    private function assertRejected(StandardJwtTokenService $service, string $token, string $case): void
    {
        try {
            $service->parseAndValidate($token);
            self::fail('Accepted ' . $case);
        } catch (TokenException $exception) {
            self::assertContains($exception->codeKey, ['INVALIDTOKEN', 'INVALIDDATA']);
        }
    }

    private function signRaw(OpenSSLAsymmetricKey $privateKey, string $payload, string $header = '{"alg":"RS256","kid":"fixture-key","typ":"winglet+jwt"}'): string
    {
        $input = $this->base64Url($header) . '.' . $this->base64Url($payload);
        self::assertTrue(openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256));
        return $input . '.' . $this->base64Url($signature);
    }

    /** @return array{OpenSSLAsymmetricKey,string} */
    private function keyPair(): array
    {
        $privateKey = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        if (!$privateKey instanceof OpenSSLAsymmetricKey) {
            self::fail('Unable to generate RSA fixture key.');
        }
        $privatePem = '';
        if (!openssl_pkey_export($privateKey, $privatePem)) {
            self::fail('Unable to export RSA fixture key.');
        }
        $details = openssl_pkey_get_details($privateKey);
        self::assertIsArray($details);
        self::assertIsString($details['key'] ?? null);
        return [$privateKey, $details['key']];
    }

    private function service(string $publicPem): StandardJwtTokenService
    {
        $file = sys_get_temp_dir() . '/winglet_canonical_jwt_' . bin2hex(random_bytes(5)) . '.php';
        file_put_contents($file, "<?php\nreturn " . var_export([
            'authentication' => ['jwt' => ['standard' => [
                'issuer' => 'https://identity.example.test',
                'keys' => ['fixture-key' => ['alg' => 'RS256', 'public_key_pem' => $publicPem]],
                'jwks' => ['enabled' => false],
            ]]],
        ], true) . ";\n");
        try {
            $config = Config::fromPhpFile($file);
        } finally {
            @unlink($file);
        }

        $logger = new NullLogger();
        return new StandardJwtTokenService($config, $logger, new JwksProvider($config, $logger));
    }

    /** @param array<string,mixed> $payload */
    private function makeJwt(OpenSSLAsymmetricKey $privateKey, array $payload): string
    {
        $header = ['alg' => 'RS256', 'kid' => 'fixture-key', 'typ' => 'winglet+jwt'];
        $input = $this->base64Url(json_encode($header, JSON_THROW_ON_ERROR)) . '.'
            . $this->base64Url(json_encode($payload, JSON_THROW_ON_ERROR));
        self::assertTrue(openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256));
        return $input . '.' . $this->base64Url($signature);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
