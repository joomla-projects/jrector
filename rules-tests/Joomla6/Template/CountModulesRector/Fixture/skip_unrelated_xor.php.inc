<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

// Not a document — an unrelated countModules() is neither rewritten nor marked.
class ModuleCounterXor
{
    public function run(): int
    {
        return $this->countModules('a xor b') + $this->countModules('a and b or c');
    }

    public function countModules(string $expression): int
    {
        return 0;
    }
}
