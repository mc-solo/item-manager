<?php

use App\Http\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

// Inventory: custody log for customer items received at the shop.
// Permission checks live in the controller, same as quick orders.
Route::middleware(['auth'])->group(function () {
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
    Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('inventory/{inventoryItem}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
    Route::put('inventory/{inventoryItem}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::post('inventory/{inventoryItem}/return', [InventoryController::class, 'markReturned'])->name('inventory.return');
    Route::post('inventory/{inventoryItem}/reopen', [InventoryController::class, 'reopen'])->name('inventory.reopen');
    Route::delete('inventory/{inventoryItem}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
});
