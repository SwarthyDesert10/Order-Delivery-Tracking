<?php
class Electronic {
    private string $electronicId;
    private string $name;
    private string $specifications;

    public function __construct(string $electronicId, string $name, string $specifications) {
        $this->electronicId = $electronicId;
        $this->name = $name;
        $this->specifications = $specifications;
    }

    public function getElectronicId(): string { return $this->electronicId; }
    public function getName(): string { return $this->name; }

    public function getDetails(): string { return 'ID: ' . $this->electronicId . ' · ' . $this->specifications; }

    // The picture is named after the ID, such as assets/items/ARD-UNO-R3.png.
    // Items without a picture get default.png.
    public function getPicture(): string {
        $picture = 'assets/items/' . basename($this->electronicId) . '.png';
        return is_file(__DIR__ . '/../' . $picture) ? $picture : 'assets/items/default.png';
    }
}
