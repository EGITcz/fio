<?php declare(strict_types=1);

namespace h4kuna\Fio\Tests\Unit\Utils;

use h4kuna\Fio\Exceptions\InvalidArgument;
use h4kuna\Fio\Tests\Fixtures\TestCase;
use h4kuna\Fio\Utils\Fio;
use Tester\Assert;

require __DIR__ . '/../../bootstrap.php';

/**
 * @testCase
 */
final class FioTest extends TestCase
{
	private string $defaultTimezone;


	public function testToDateWithOffset(): void
	{
		Assert::same('2015-03-31T00:00:00+02:00', Fio::toDate('2015-03-31+0200')->format(DATE_ATOM));
		Assert::same('2015-01-31T00:00:00+01:00', Fio::toDate('2015-01-31+0100')->format(DATE_ATOM));
	}


	public function testToDateWithoutOffset(): void
	{
		Assert::same('2015-01-31T00:00:00+01:00', Fio::toDate('2015-01-31')->format(DATE_ATOM));
		Assert::same('2015-07-31T00:00:00+02:00', Fio::toDate('2015-07-31')->format(DATE_ATOM));
	}


	public function testToDateSameMomentForBothFormats(): void
	{
		Assert::same(Fio::toDate('2015-03-31+0200')->getTimestamp(), Fio::toDate('2015-03-31')->getTimestamp());
		Assert::same(Fio::toDate('2015-12-31+0100')->getTimestamp(), Fio::toDate('2015-12-31')->getTimestamp());
	}


	public function testToDateInvalid(): void
	{
		Assert::exception(static fn () => Fio::toDate('foo'), InvalidArgument::class, 'Unsupported date format "foo".');
		Assert::exception(static fn () => Fio::toDate(''), InvalidArgument::class);
	}


	protected function setUp(): void
	{
		// the server timezone must not affect the result
		$this->defaultTimezone = date_default_timezone_get();
		date_default_timezone_set('UTC');
	}


	protected function tearDown(): void
	{
		date_default_timezone_set($this->defaultTimezone);
	}

}

(new FioTest())->run();
