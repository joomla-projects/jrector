<?php

class ExampleModel
{
    public function check($id, $items)
    {
        if ($id === 1) {
            return true;
        } elseif ($id === 2) {
            $this->setError('Elseif error');
            return false;
        }

        for ($i = 0; $i < 3; $i++) {
            $this->setError('For error');
            return false;
        }

        foreach ($items as $item) {
            $this->setError('Foreach error');
            return false;
        }

        while ($id) {
            $this->setError('While error');
            return false;
        }

        try {
            $this->setError('Try error');
            return false;
        } catch (\RuntimeException $e) {
            $this->setError('Catch error');
            return false;
        } finally {
            $this->setError('Finally error');
            return false;
        }
    }
}
-----
<?php

class ExampleModel
{
    public function check($id, $items)
    {
        if ($id === 1) {
            return true;
        } elseif ($id === 2) {
            throw new \Exception('Elseif error');
        }

        for ($i = 0; $i < 3; $i++) {
            throw new \Exception('For error');
        }

        foreach ($items as $item) {
            throw new \Exception('Foreach error');
        }

        while ($id) {
            throw new \Exception('While error');
        }

        try {
            throw new \Exception('Try error');
        } catch (\RuntimeException $e) {
            throw new \Exception('Catch error');
        } finally {
            throw new \Exception('Finally error');
        }
    }
}
