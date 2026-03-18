<?php

namespace Kirby\Retour;

use Kirby\Data\Data;
use Kirby\Exception\LogicException;
use Kirby\Filesystem\Dir;
use Throwable;

/**
 * Handles reading from/writing to the config file
 */
class Config
{
	protected array $data;

	public function __construct(
		protected Retour $retour
	) {
		$this->read();
	}

	public function data(string|null $key = null): mixed
	{
		if ($key === null) {
			return $this->data;
		}

		return $this->data[$key] ?? null;
	}

	public function file(): string
	{
		$default = $this->retour->kirby()->root('config') . '/retour.yml';
		$path    = $this->retour->option('config', $default);

		if (is_callable($path) === true) {
			$path = $path();
		}

		return $path;
	}

	public function read(): array
	{
		try {
			$file = $this->file();
			return $this->data = $this->readFile($file);
		} catch (Throwable) {
			return $this->data = [];
		}
	}

	public function write(
		string|array $key,
		mixed $value = null
	): array {
		$file = $this->file();
		$data = $this->data;

		if (is_array($key) === true) {
			$data = array_merge($data, $key);
		} else {
			$data[$key] = $value;
		}

		Dir::make(dirname($file), true);

		if ($this->writeFile($file, $data) === true) {
			return $this->data = $data;
		}

		// @codeCoverageIgnoreStart
		throw new LogicException('Retour: writing config file failed');
		// @codeCoverageIgnoreEnd
	}

	protected function readFile(string $file): array
	{
		$reader = $this->retour->option('reader');
		if (is_callable($reader) === true) {
			return $reader($file);
		}

		return Data::read($file);
	}

	protected function writeFile(string $file, array $data): bool
	{
		$writer = $this->retour->option('writer');
		if (is_callable($writer) === true) {
			return $writer($file, $data) === true;
		}

		return Data::write($file, $data);
	}
}
