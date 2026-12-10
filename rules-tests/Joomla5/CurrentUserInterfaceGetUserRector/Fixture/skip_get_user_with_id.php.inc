<?php

use Joomla\CMS\Factory;

class CurrentUserWithIdModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function getAuthor(int $id)
    {
        $author = Factory::getUser($id);
        $other  = JFactory::getUser(42);

        return $author;
    }
}
