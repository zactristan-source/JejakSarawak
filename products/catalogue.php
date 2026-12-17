<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/store-helpers.php';

function catalogue_parse_price(mixed $value): ?string
{
    $value = trim((string) $value);
    if ($value === '' || !preg_match('/^\d{1,5}(?:\.\d{1,2})?$/', $value)) {
        return null;
    }
    return number_format((float) $value, 2, '.', '');
}

function catalogue_parse_filters(array $input): array
{
    $query = substr(trim((string) ($input['q'] ?? '')), 0, 100);
    $categoryId = filter_var($input['category'] ?? null, FILTER_VALIDATE_INT);
    if ($categoryId === false || $categoryId === null || $categoryId < 1) {
        $categoryId = null;
    }

    $minimumPrice = catalogue_parse_price($input['min_price'] ?? '');
    $maximumPrice = catalogue_parse_price($input['max_price'] ?? '');
    $filterError = '';

    if ($minimumPrice !== null && $maximumPrice !== null && (float) $minimumPrice > (float) $maximumPrice) {
        $minimumPrice = null;
        $maximumPrice = null;
        $filterError = 'Minimum price cannot be higher than maximum price. Please enter the range again.';
    }

    $allowedSorts = ['recommended', 'price_asc', 'price_desc', 'newest'];
    $sort = (string) ($input['sort'] ?? 'recommended');
    if (!in_array($sort, $allowedSorts, true)) {
        $sort = 'recommended';
    }

    $page = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT);
    if ($page === false || $page === null || $page < 1) {
        $page = 1;
    }

    return [
        'q' => $query,
        'category_id' => $categoryId,
        'min_price' => $minimumPrice,
        'max_price' => $maximumPrice,
        'sort' => $sort,
        'page' => $page,
        'filter_error' => $filterError,
    ];
}

function catalogue_where(array $filters): array
{
    $conditions = ['p.is_available = 1'];
    $parameters = [];

    if ($filters['q'] !== '') {
        $searchValue = '%' . $filters['q'] . '%';
        $conditions[] = '(p.product_name LIKE :search_name OR p.description LIKE :search_description OR c.category_name LIKE :search_category)';
        $parameters[':search_name'] = $searchValue;
        $parameters[':search_description'] = $searchValue;
        $parameters[':search_category'] = $searchValue;
    }
    if ($filters['category_id'] !== null) {
        $conditions[] = 'p.category_id = :category_id';
        $parameters[':category_id'] = (int) $filters['category_id'];
    }
    if ($filters['min_price'] !== null) {
        $conditions[] = 'p.price >= :min_price';
        $parameters[':min_price'] = $filters['min_price'];
    }
    if ($filters['max_price'] !== null) {
        $conditions[] = 'p.price <= :max_price';
        $parameters[':max_price'] = $filters['max_price'];
    }

    return [implode(' AND ', $conditions), $parameters];
}

function catalogue_bind_parameters(PDOStatement $statement, array $parameters): void
{
    foreach ($parameters as $name => $value) {
        $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
}

function fetch_catalogue_products(PDO $pdo, array $filters, int $limit = 6, int $offset = 0): array
{
    [$where, $parameters] = catalogue_where($filters);
    $orderBy = match ($filters['sort']) {
        'price_asc' => 'p.price ASC, p.product_id DESC',
        'price_desc' => 'p.price DESC, p.product_id DESC',
        'newest' => 'p.created_at DESC, p.product_id DESC',
        default => 'p.is_featured DESC, p.created_at DESC, p.product_id DESC',
    };

    $sql = "
        SELECT p.product_id, p.category_id, p.product_name, p.description, p.price,
               p.stock_quantity, p.image_path, p.is_available, p.is_featured,
               p.created_at, c.category_name
        FROM products p
        INNER JOIN categories c ON c.category_id = p.category_id
        WHERE {$where}
        ORDER BY {$orderBy}
        LIMIT :limit OFFSET :offset
    ";

    $statement = $pdo->prepare($sql);
    catalogue_bind_parameters($statement, $parameters);
    $statement->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
    $statement->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

function count_catalogue_products(PDO $pdo, array $filters): int
{
    [$where, $parameters] = catalogue_where($filters);
    $statement = $pdo->prepare("
        SELECT COUNT(*)
        FROM products p
        INNER JOIN categories c ON c.category_id = p.category_id
        WHERE {$where}
    ");
    catalogue_bind_parameters($statement, $parameters);
    $statement->execute();

    return (int) $statement->fetchColumn();
}

function fetch_catalogue_categories(PDO $pdo): array
{
    return $pdo->query("
        SELECT category_id, category_name
        FROM categories
        ORDER BY category_name ASC
    ")->fetchAll();
}

function fetch_home_categories(PDO $pdo): array
{
    return $pdo->query("
        SELECT c.category_id, c.category_name, COUNT(p.product_id) AS product_count,
            (
                SELECT p2.image_path
                FROM products p2
                WHERE p2.category_id = c.category_id AND p2.is_available = 1
                ORDER BY p2.is_featured DESC, p2.created_at DESC, p2.product_id DESC
                LIMIT 1
            ) AS image_path
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.category_id AND p.is_available = 1
        GROUP BY c.category_id, c.category_name
        ORDER BY c.category_id ASC
    ")->fetchAll();
}

function fetch_featured_products(PDO $pdo, int $limit = 4): array
{
    $statement = $pdo->prepare("
        SELECT p.product_id, p.category_id, p.product_name, p.description, p.price,
               p.stock_quantity, p.image_path, p.is_available, p.is_featured,
               p.created_at, c.category_name
        FROM products p
        INNER JOIN categories c ON c.category_id = p.category_id
        WHERE p.is_available = 1
        ORDER BY p.is_featured DESC, p.created_at DESC, p.product_id DESC
        LIMIT :limit
    ");
    $statement->bindValue(':limit', max(1, min($limit, 12)), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

function fetch_product_detail(PDO $pdo, int $productId): ?array
{
    $statement = $pdo->prepare("
        SELECT p.product_id, p.category_id, p.product_name, p.description, p.price,
               p.stock_quantity, p.image_path, p.is_available, p.is_featured,
               p.created_at, c.category_name
        FROM products p
        INNER JOIN categories c ON c.category_id = p.category_id
        WHERE p.product_id = :product_id AND p.is_available = 1
        LIMIT 1
    ");
    $statement->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $statement->execute();
    $product = $statement->fetch();

    return $product === false ? null : $product;
}

function catalogue_page_url(array $filters, int $page): string
{
    $query = [
        'q' => $filters['q'],
        'category' => $filters['category_id'],
        'min_price' => $filters['min_price'],
        'max_price' => $filters['max_price'],
        'sort' => $filters['sort'],
        'page' => $page,
    ];
    $query = array_filter($query, static fn ($value): bool => $value !== null && $value !== '');

    return app_url('products/index.php') . '?' . http_build_query($query);
}
