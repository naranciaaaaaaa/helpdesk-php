<?php

class Utilisateur
{
    public int $id;
    public string $lastName;
    public string $firstName;
    public string $email;

    public function __construct(
        int $id,
        string $lastName,
        string $firstName,
        string $email
    ) {
        $this->id = $id;
        $this->lastName = $lastName;
        $this->firstName = $firstName;
        $this->email = $email;
    }

    public function display(): void
    {
        echo "Utilisateur n°" . $this->id . " : " . $this->firstName . " " . $this->lastName . PHP_EOL;
        echo "  E-mail : " . $this->email . PHP_EOL;
    }

    public function changeEmail(string $newEmail): void
    {
        $this->email = $newEmail;
    }
}
