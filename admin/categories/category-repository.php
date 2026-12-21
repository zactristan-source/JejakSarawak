<?php

declare(strict_types=1);

/**
 * JejakSarawak - Category Repository
 * Owner: Member 5
 *
 * Handles database operations for product categories.
 * Uses the shared PDO connection supplied by the application.
 */

final class AdminCategoryRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retrieve all categories and their product counts.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                c.category_id,
                c.category_name,
                COUNT(p.product_id) AS product_count
            FROM categories c
            LEFT JOIN products p
                ON c.category_id = p.category_id
            GROUP BY
                c.category_id,
                c.category_name
            ORDER BY c.category_name ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve a single category by ID.
     */
    public function findById(int $categoryId): ?array
    {
        $sql = "
            SELECT category_id, category_name
            FROM categories
            WHERE category_id = :category_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'category_id' => $categoryId
        ]);

        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        return $category === false ? null : $category;
    }

    /**
     * Check whether a category name already exists.
     * Exclude the current category when editing.
     */
    public function nameExists(
        string $categoryName,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM categories
            WHERE category_name = :category_name
        ";

        $params = [
            'category_name' => $categoryName
        ];

        if ($excludeId !== null) {
            $sql .= " AND category_id != :exclude_id";

            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a category.
     */
    public function create(string $categoryName): int
    {
        $sql = "
            INSERT INTO categories (category_name)
            VALUES (:category_name)
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'category_name' => $categoryName
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an existing category.
     */
    public function update(
        int $categoryId,
        string $categoryName
    ): void {
        $sql = "
            UPDATE categories
            SET category_name = :category_name
            WHERE category_id = :category_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'category_name' => $categoryName,
            'category_id' => $categoryId
        ]);
    }

    /**
     * Count products associated with a category.
     */
    public function countProducts(int $categoryId): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM products
            WHERE category_id = :category_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'category_id' => $categoryId
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Delete an existing category.
     *
     * The database foreign key prevents deletion
     * when products reference the category.
     */
    public function delete(int $categoryId): bool
    {
        $sql = "
            DELETE FROM categories
            WHERE category_id = :category_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'category_id' => $categoryId
        ]);

        return $stmt->rowCount() > 0;
    }
}