<?php

declare(strict_types=1);

namespace Core;

class Request
{
    private array $get;

    private array $post;

    private array $rawPost;

    public function __construct(?array $get = null, ?array $post = null)
    {
        $this->get = $this->clean($get ?? $_GET);
        $this->rawPost = $post ?? $_POST;
        $this->post = $this->clean($this->rawPost);
    }

    public function getGet(?string $key = null): mixed
    {
        if ($key === null) {
            return $this->get;
        }

        return $this->get[$key] ?? null;
    }

    public function getPost(?string $key = null): mixed
    {
        if ($key === null) {
            return $this->post;
        }

        return $this->post[$key] ?? null;
    }

    public function getPostRaw(?string $key = null): mixed
    {
        if ($key === null) {
            return $this->rawPost;
        }

        return $this->rawPost[$key] ?? null;
    }

    public function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function clean(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = $this->clean($value);
            } elseif (is_string($value)) {
                $values[$key] = trim(stripslashes($value));
            }
        }

        return $values;
    }
}
