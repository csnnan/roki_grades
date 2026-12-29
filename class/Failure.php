<?php
namespace XoopsModules\Roki_grades;

/** 可直接顯示給使用者的錯誤；getMessage() 為已翻譯文字。 */
final class Failure extends \RuntimeException
{
    public static function of(string $key, ...$args): self
    {
        return new self(Page::l($key, ...$args));
    }
}
