<?php

namespace Acme\Component\Example\Site\Model;

use Acme\Foo\CMSObject;

// CMSObject classes from other namespaces and names merely ending in CMSObject must not be touched.
class ExampleModel
{
    /**
     * @var CMSObject
     */
    public CMSObject $item;

    /**
     * @return CMSObject
     */
    public function getItem(): CMSObject
    {
        return $this->item;
    }

    /**
     * @return MyCMSObject
     */
    public function getOther(): MyCMSObject
    {
        return new MyCMSObject();
    }

    /**
     * @return \Acme\Foo\CMSObject|null
     */
    public function findItem(): ?\Acme\Foo\CMSObject
    {
        return null;
    }
}
