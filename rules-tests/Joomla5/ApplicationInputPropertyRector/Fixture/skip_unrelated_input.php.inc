<?php

class SomeFormHelper
{
    public $input;
}

// ->input on objects that are not applications must not be changed.
class MyUnrelatedController extends \Joomla\CMS\MVC\Controller\BaseController
{
    /**
     * @var SomeFormHelper
     */
    protected $helper;

    public function execute(string $task): void
    {
        $a = $this->helper->input;
        $b = $this->getHelper()->input;
        $c = $this->input->get('id');
    }

    public function handle(SomeFormHelper $form, $unknown): void
    {
        $d = $form->input;
        $e = $unknown->input;
    }

    private function getHelper(): SomeFormHelper
    {
        return $this->helper;
    }
}
