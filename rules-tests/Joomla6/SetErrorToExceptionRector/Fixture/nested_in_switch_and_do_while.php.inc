<?php

class ExampleModel
{
    public function check($type, $items)
    {
        switch ($type) {
            case 'a':
                $this->setError('Type a is not allowed');
                return false;
            default:
                break;
        }

        do {
            $this->setError('Loop failed');
            return false;
        } while ($items);

        return true;
    }
}
-----
<?php

class ExampleModel
{
    public function check($type, $items)
    {
        switch ($type) {
            case 'a':
                throw new \Exception('Type a is not allowed');
            default:
                break;
        }

        do {
            throw new \Exception('Loop failed');
        } while ($items);

        return true;
    }
}
