<?php
abstract class JHtmlCalls
{
    public static function a(): string
    {
        return self::b() . static::c() . JHtmlCalls::b() . JHtmlOther::foo() . JText::_('COM_EXAMPLE_FOO');
    }

    public static function b(): string
    {
        return "b";
    }

    protected static function c(): string
    {
        $callback = static function () {
            return self::b();
        };

        return $callback();
    }
}
-----
<?php
namespace Acme\Example\Administrator\Service\Html;

class Calls
{
    public function a(): string
    {
        return $this->b() . $this->c() . $this->b() . \Acme\Example\Administrator\Service\Html\Other::foo() . \JText::_('COM_EXAMPLE_FOO');
    }

    public function b(): string
    {
        return "b";
    }

    protected function c(): string
    {
        $callback = static function () {
            return self::b();
        };

        return $callback();
    }
}
