<?php declare(strict_types=1);

namespace h4kuna\Fio\Utils;

use h4kuna\Fio\Exceptions\InvalidArgument;
use h4kuna\Fio\Exceptions\InvalidState;
use h4kuna\Fio\Exceptions\ServiceUnavailable;
use Nette\Utils\DateTime;
use Psr\Http\Message\ResponseInterface;

if (Fio::is32bitOS()) {
	throw new InvalidState('This library does not support 32bit OS.');
}

/**
 * @see doc https://www.fio.cz/docs/cz/API_Bankovnictvi.pdf
 * @support 1.8
 */
final class Fio
{
	/** @var string url Fio REST API */
	public const REST_URL = 'https://fioapi.fio.cz/v1/rest/';

	/** Fio sends local Czech dates, use it when the value has no offset. */
	private const TIMEZONE = 'Europe/Prague';

	private function __construct()
	{
	}


	public static function date(int|string|\DateTimeInterface $date, string $format = 'Y-m-d'): string
	{
		return DateTime::from($date)->format($format);
	}

	/**
	 * @throws ServiceUnavailable
	 */
	public static function getContents(ResponseInterface $response): string
	{
		$body = $response->getBody();

		try {
			return $body->getContents();
		} catch (\RuntimeException $e) {
			throw new ServiceUnavailable($e->getMessage(), $e->getCode());
		}
	}

	/**
	 * Accepts "2015-03-31+0200" (original format) and "2015-03-31" (without offset).
	 *
	 * @throws InvalidArgument
	 */
	public static function toDate(string $value): \DateTimeImmutable
	{
		$date = \DateTimeImmutable::createFromFormat('!Y-m-dO', $value);
		if ($date === false) {
			$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone(self::TIMEZONE));
		}

		if ($date === false) {
			throw new InvalidArgument(sprintf('Unsupported date format "%s".', $value));
		}

		return $date;
	}


	public static function is32bitOS(): bool
	{
		return PHP_INT_SIZE === 4;
	}

}
