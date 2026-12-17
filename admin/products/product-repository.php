<?php

declare(strict_types=1);

/**
 * JejakSarawak - Product Repository
 * Owner: Member 5
 *
 * Handles database operations for products.
 * Uses the PDO connection supplied by the application.
 */

final class AdminProductRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve products with their category names.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                p.product_id,
                p.category_id,
                c.category_name,
                p.product_name,
                p.description,
                p.price,
                p.stock_quantity,
                p.image_path,
                p.is_available,
                p.is_featured,
                p.created_at
            FROM products p
            INNER JOIN categories c
                ON p.category_id = c.category_id
            ORDER BY p.product_id DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve one product by ID.
     */
    public function findById(int $productId): ?array
    {
        $sql = "
            SELECT
                p.*,
                c.category_name
            FROM products p
            INNER JOIN categories c
                ON p.category_id = c.category_id
            WHERE p.product_id = :product_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'product_id' => $productId
        ]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product === false ? null : $product;
    }

    /**
     * Check for a duplicate product name
     * within the same category.
     */
    public function nameExists(
        int $categoryId,
        string $productName,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM products
            WHERE category_id = :category_id
                AND product_name = :product_name
        ";

        $params = [
            'category_id' => $categoryId,
            'product_name' => $productName
        ];

        if ($excludeId !== null) {
            $sql .= " AND product_id != :exclude_id";

            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new product.
     */
    public function create(
        int $categoryId,
        string $productName,
        string $description,
        string $price,
        int $stockQuantity,
        string $imagePath,
        bool $isAvailable,
        bool $isFeatured
    ): int {
        $sql = "
            INSERT INTO products (
                category_id,
                product_name,
                description,
                price,
                stock_quantity,
                image_path,
                is_available,
                is_featured
            )
            VALUES (
                :category_id,
                :product_name,
                :description,
                :price,
                :stock_quantity,
                :image_path,
                :is_available,
                :is_featured
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'category_id' => $categoryId,
            'product_name' => $productName,
            'description' => $description,
            'price' => $price,
            'stock_quantity' => $stockQuantity,
            'image_path' => $imagePath,
            'is_available' => (int) $isAvailable,
            'is_featured' => (int) $isFeatured
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update general product information.
     *
     * Price and stock changes are handled separately
     * by the audited update operation.
     */
    public function updateDetails(
        int $productId,
        int $categoryId,
        string $productName,
        string $description,
        string $imagePath,
        bool $isAvailable,
        bool $isFeatured
    ): void {
        $sql = "
            UPDATE products
            SET
                category_id = :category_id,
                product_name = :product_name,
                description = :description,
                image_path = :image_path,
                is_available = :is_available,
                is_featured = :is_featured
            WHERE product_id = :product_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'category_id' => $categoryId,
            'product_name' => $productName,
            'description' => $description,
            'image_path' => $imagePath,
            'is_available' => (int) $isAvailable,
            'is_featured' => (int) $isFeatured,
            'product_id' => $productId
        ]);
    }

    /**
     * Count cart references to a product.
     */
    public function countCartReferences(int $productId): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM cart_items
            WHERE product_id = :product_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'product_id' => $productId
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count historical order references to a product.
     */
    public function countOrderReferences(int $productId): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM order_items
            WHERE product_id = :product_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'product_id' => $productId
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Change product availability.
     */
    public function setAvailability(
        int $productId,
        bool $isAvailable
    ): void {
        $sql = "
            UPDATE products
            SET is_available = :is_available
            WHERE product_id = :product_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'is_available' => (int) $isAvailable,
            'product_id' => $productId
        ]);
    }

    /**
     * Delete an unreferenced product.
     *
     * Foreign keys prevent deletion when cart items
     * or order items reference the product.
     */
    public function delete(int $productId): bool
    {
        $sql = "
            DELETE FROM products
            WHERE product_id = :product_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'product_id' => $productId
        ]);

        return $stmt->rowCount() > 0;
    }
}