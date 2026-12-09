<?php

class ExampleModel
{
    public function save($data)
    {
        try {
            $this->store($data);
        } catch (\RuntimeException $e) {
            $this->setError($e);
            return false;
        }

        return true;
    }
}
-----
<?php

class ExampleModel
{
    public function save($data)
    {
        try {
            $this->store($data);
        } catch (\RuntimeException $e) {
            throw $e;
        }

        return true;
    }
}
