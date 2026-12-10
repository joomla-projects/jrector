<?php

class ExampleModel
{
    public function save($table, $message)
    {
        if (!$table->store()) {
            $this->setError($table->getError());
            return false;
        }

        if (!$table->check()) {
            $this->setError($message);
            return false;
        }

        return true;
    }
}
-----
<?php

class ExampleModel
{
    public function save($table, $message)
    {
        if (!$table->store()) {
            $error = $table->getError();
            throw $error instanceof \Throwable ? $error : new \Exception((string) $error);
        }

        if (!$table->check()) {
            throw $message instanceof \Throwable ? $message : new \Exception((string) $message);
        }

        return true;
    }
}
