<?php

namespace Ade\BugBell\Support;

use Exception;
use ReflectionClass;
use Throwable;

class SerializedThrowable
{
    public function __construct(
        public string $class,
        public string $message,
        public int $code,
        public string $file,
        public int $line,
        public string $trace,
    ) {}

    public static function fromThrowable(Throwable $exception): self
    {
        return new self(
            class: $exception::class,
            message: $exception->getMessage(),
            code: (int) $exception->getCode(),
            file: $exception->getFile(),
            line: $exception->getLine(),
            trace: $exception->getTraceAsString(),
        );
    }

    public function toThrowable(): Throwable
    {
        $exception = new Exception($this->message, $this->code);

        $reflection = new ReflectionClass($exception);

        foreach (['file' => $this->file, 'line' => $this->line] as $property => $value) {
            $prop = $reflection->getProperty($property);
            $prop->setAccessible(true);
            $prop->setValue($exception, $value);
        }

        return $exception;
    }
}
