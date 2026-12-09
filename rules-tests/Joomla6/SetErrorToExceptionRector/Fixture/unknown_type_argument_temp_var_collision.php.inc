<?php

class ExampleModel
{
    public function save($table, $error)
    {
        if (!$table->store()) {
            $this->setError($table->getError());
            return false;
        }

        return $error;
    }
}
-----
<?php

class ExampleModel
{
    public function save($table, $error)
    {
        if (!$table->store()) {
            $error2 = $table->getError();
            throw $error2 instanceof \Throwable ? $error2 : new \Exception((string) $error2);
        }

        return $error;
    }
}
