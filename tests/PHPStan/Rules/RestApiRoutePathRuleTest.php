<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\PHPStan\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use TeamMatePro\TmpStandards\PHPStan\Rules\RestApiRoutePathRule;

/**
 * @extends RuleTestCase<RestApiRoutePathRule>
 */
#[CoversClass(RestApiRoutePathRule::class)]
final class RestApiRoutePathRuleTest extends RuleTestCase
{
    private const TIP_ARCH_003 = 'See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/architecture/ARCH-003-rest-api-http-semantics.md';

    private const TIP_ARCH_002 = 'See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/architecture/ARCH-002-no-content-format-in-route-path.md';

    private const FIXTURES = __DIR__ . '/../../_Data/Fixtures/RestApiRoute/';

    /** @var list<string> */
    private array $prefixes = ['/api'];

    protected function getRule(): Rule
    {
        return new RestApiRoutePathRule($this->prefixes);
    }

    public function testValidRoutesWithClassPrefixPassWithoutErrors(): void
    {
        $this->analyse([self::FIXTURES . 'ValidRoutesController.php'], []);
    }

    public function testRoutesOutsideTheApiPrefixAndNonLiteralPathsAreIgnored(): void
    {
        $this->analyse([self::FIXTURES . 'NonApiRoutesController.php'], []);
    }

    public function testInvalidRoutePathsAreReported(): void
    {
        $this->analyse(
            [self::FIXTURES . 'InvalidRoutesController.php'],
            [
                [
                    'REST API route "/api/trainingSessions" has segment "trainingSessions" that is not lowercase kebab-case (e.g. "training-sessions").',
                    11,
                    self::TIP_ARCH_003,
                ],
                [
                    'REST API route "/api/user_settings" has segment "user_settings" that is not lowercase kebab-case (e.g. "user-settings").',
                    16,
                    self::TIP_ARCH_003,
                ],
                [
                    'REST API route "/api/players/" must not end with a trailing slash.',
                    21,
                    self::TIP_ARCH_003,
                ],
                [
                    'REST API route "/api/reports/{id}.{_format}" must not contain a file extension in segment "{id}.{_format}". Select the format with the Accept header.',
                    26,
                    self::TIP_ARCH_003,
                ],
                [
                    'REST API route "/api/invoices/{id}/download-pdf" contains a content format in segment "download-pdf". Select the format with the Accept header.',
                    31,
                    self::TIP_ARCH_002,
                ],
                [
                    'REST API route "/api/clubs/{clubId}/teams/{teamId}/players/{playerId}" has 3 path parameters, at most 2 are allowed. Expose the deeper resource as a top-level resource with a filter.',
                    36,
                    self::TIP_ARCH_003,
                ],
                [
                    'REST API route "/api/files/{name}_Copy" has segment "{name}_Copy" that is not lowercase kebab-case (e.g. "{name}-copy").',
                    41,
                    self::TIP_ARCH_003,
                ],
            ],
        );
    }

    public function testClassLevelRouteOfInvokableControllerIsChecked(): void
    {
        $this->analyse(
            [self::FIXTURES . 'InvokableRouteController.php'],
            [
                [
                    'REST API route "/api/Invoices/{id}" has segment "Invoices" that is not lowercase kebab-case (e.g. "invoices").',
                    9,
                    self::TIP_ARCH_003,
                ],
            ],
        );
    }

    public function testInvokeRouteIsCombinedWithClassPrefix(): void
    {
        $this->analyse(
            [self::FIXTURES . 'InvokableWithMethodRouteController.php'],
            [
                [
                    'REST API route "/api/orders/{id}/lineItems" has segment "lineItems" that is not lowercase kebab-case (e.g. "line-items").',
                    12,
                    self::TIP_ARCH_003,
                ],
            ],
        );
    }

    public function testConfiguredPrefixReplacesTheDefault(): void
    {
        $this->prefixes = ['/v1/'];

        $this->analyse(
            [self::FIXTURES . 'CustomPrefixController.php'],
            [
                [
                    'REST API route "/v1/Items" has segment "Items" that is not lowercase kebab-case (e.g. "items").',
                    11,
                    self::TIP_ARCH_003,
                ],
            ],
        );
    }
}
