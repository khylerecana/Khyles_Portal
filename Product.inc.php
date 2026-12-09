<?php

// Parent Class

class Product {
    protected bool $onsale = false;
    protected int $inventory = 0;
    protected int $discount = 0; // Add discount property

    // Inventory and Discount
    public function putonsale() { // put on sale method
        $this->onsale = true;
    }

    public function takeoffsale() { // take off sale method
        $this->onsale = false;
    }

    public function restock(int $amount): void { // restock method
        if ($amount < 0) {
            throw new Exception("Restock amount cannot be negative");
        }
        $this->inventory += $amount; // Increase inventory by the specified amount
    }

    public function getInventory() { // get inventory method
        return $this->inventory;
    }

    public function isOnSale() { // check if product is on sale
        return $this->onsale;
    }

    // ADD DISCOUNT METHOD
    public function setDiscount(int $percent) {
        if ($percent < 0 || $percent > 100) {
            throw new Exception("Discount must be between 0 and 100");
        }
        $this->discount = $percent;
    }

    public function getDiscount() { 
        return $this->discount;
    }
}
?>