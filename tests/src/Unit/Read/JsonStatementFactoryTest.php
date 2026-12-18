<?php declare(strict_types=1);

namespace h4kuna\Fio\Tests\Unit\Read;

use GuzzleHttp\Psr7\Response;
use h4kuna\Fio\Read\Json;
use h4kuna\Fio\Read\Transaction;
use h4kuna\Fio\Read\TransactionFactory;
use h4kuna\Fio\Tests\Fixtures\FioFactory;
use h4kuna\Fio\Tests\Fixtures\MyTransaction;
use h4kuna\Fio\Tests\Fixtures\TestCase;
use Tester\Assert;
use function h4kuna\Fio\Tests\loadResult;

require __DIR__ . '/../../bootstrap.php';

/**
 * @testCase
 */
final class JsonStatementFactoryTest extends TestCase
{

	public function testCustomTransactionClass(): void
	{
		$fioFactory = (new class extends FioFactory {
			protected function createReader(): Json
			{
				return new Json((new class extends TransactionFactory {
					protected function createTransaction(): object
					{
						return new MyTransaction();
					}

				}));
			}

		});
		$json = $fioFactory->getReader();
		$sourceJson = loadResult('raw://2015-01-01-2015-04-16-transactions.json');
		assert(is_string($sourceJson));
		$list = $json->create(new Response(body: $sourceJson));

		Assert::same(10, count($list));
		$match = false;
		foreach ($list as $item) {
			assert($item instanceof MyTransaction);
			Assert::type(MyTransaction::class, $item);
			if ($item->amount === 0.25) {
				Assert::same('0000', $item->bank_code);
				Assert::same('', $item->to_account);
				$match = true;
			}
		}

		Assert::true($match);
	}


	public function testDatesWithoutOffset(): void
	{
		$sourceJson = loadResult('raw://2015-01-01-2015-04-16-transactions.json');
		assert(is_string($sourceJson));
		// Fio stopped sending the offset: "2015-01-31+0100" -> "2015-01-31"
		$withoutOffset = preg_replace('/(\d{4}-\d{2}-\d{2})[+-]\d{4}/', '$1', $sourceJson);
		assert(is_string($withoutOffset));
		Assert::notSame($sourceJson, $withoutOffset);

		$json = (new FioFactory())->getReader();
		$original = $json->create(new Response(body: $sourceJson));
		$list = $json->create(new Response(body: $withoutOffset));

		$info = $list->getInfo();
		assert($info->dateStart instanceof \DateTimeImmutable && $info->dateEnd instanceof \DateTimeImmutable);
		Assert::same('2015-01-01T00:00:00+01:00', $info->dateStart->format(DATE_ATOM));
		Assert::same('2015-04-16T00:00:00+02:00', $info->dateEnd->format(DATE_ATOM));

		$originalDates = [];
		foreach ($original as $transaction) {
			assert($transaction instanceof Transaction);
			$originalDates[] = $transaction->moveDate->format(DATE_ATOM);
		}

		$dates = [];
		foreach ($list as $transaction) {
			assert($transaction instanceof Transaction);
			$dates[] = $transaction->moveDate->format(DATE_ATOM);
		}

		Assert::same(10, count($dates));
		Assert::same($originalDates, $dates);
	}

}

(new JsonStatementFactoryTest())->run();
