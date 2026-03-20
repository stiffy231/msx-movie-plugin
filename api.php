<?php
/**
 * FilmHub MSX - PHP API Пример
 * 
 * Этот файл демонстрирует как создать backend API
 * для плагина MediaStationX
 * 
 * Установка:
 * 1. Загрузите на PHP хостинг
 * 2. Настройте API_BASE в plugin/index.html
 * 3. Используйте URL: https://yourdomain.com/api.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

// ============================================
// Конфигурация
// ============================================
$API_KEY = ''; // Ваш API ключ от кинопоиска/themoviedb
$CACHE_DIR = __DIR__ . '/cache/';
$CACHE_TIME = 300; // 5 минут

// ============================================
// Обработка запросов
// ============================================
$action = $_GET['action'] ?? '';
$category = $_GET['category'] ?? '';
$query = $_GET['query'] ?? '';

switch ($action) {
    case 'movies':
        echo json_encode(getMoviesByCategory($category));
        break;
    
    case 'search':
        echo json_encode(searchMovies($query));
        break;
    
    case 'movie':
        $id = $_GET['id'] ?? '';
        echo json_encode(getMovieDetails($id));
        break;
    
    default:
        echo json_encode(['error' => 'Invalid action']);
}

// ============================================
// Функции API
// ============================================

function getMoviesByCategory($category) {
    // Пример: интеграция с The Movie DB API
    // Зарегистрируйтесь на https://www.themoviedb.org/settings/api
    
    $genres = [
        'new' => '', // Сортировка по дате
        'popular' => 'popularity.desc',
        'action' => '28',
        'comedy' => '35',
        'drama' => '18',
        'horror' => '27',
        'scifi' => '878',
        'romance' => '10749'
    ];
    
    $genreId = $genres[$category] ?? '';
    $cacheFile = getCacheFile('movies_' . $category);
    
    if ($cached = getCached($cacheFile)) {
        return $cached;
    }
    
    // Запрос к TMDB API
    $url = 'https://api.themoviedb.org/3/discover/movie?' . http_build_query([
        'api_key' => $GLOBALS['API_KEY'],
        'language' => 'ru-RU',
        'sort_by' => $genreId ?: 'primary_release_date.desc',
        'page' => 1,
        'with_genres' => $genreId
    ]);
    
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    $movies = [];
    foreach ($data['results'] ?? [] as $movie) {
        $movies[] = [
            'id' => $movie['id'],
            'title' => $movie['title'],
            'description' => $movie['overview'] ?: 'Описание отсутствует',
            'poster' => 'https://image.tmdb.org/t/p/w500' . ($movie['poster_path'] ?: ''),
            'backdrop' => 'https://image.tmdb.org/t/p/w1280' . ($movie['backdrop_path'] ?: ''),
            'rating' => $movie['vote_average'] ?? 0,
            'year' => substr($movie['release_date'] ?? '', 0, 4),
            'videoUrl' => '', // Здесь должна быть ссылка на видео
        ];
    }
    
    $result = [
        'success' => true,
        'data' => $movies,
        'total' => $data['total_results'] ?? 0
    ];
    
    setCache($cacheFile, $result);
    return $result;
}

function searchMovies($query) {
    if (empty($query)) {
        return ['success' => false, 'error' => 'Empty query'];
    }
    
    $cacheFile = getCacheFile('search_' . md5($query));
    
    if ($cached = getCached($cacheFile)) {
        return $cached;
    }
    
    $url = 'https://api.themoviedb.org/3/search/movie?' . http_build_query([
        'api_key' => $GLOBALS['API_KEY'],
        'language' => 'ru-RU',
        'query' => $query,
        'page' => 1
    ]);
    
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    $movies = [];
    foreach ($data['results'] ?? [] as $movie) {
        $movies[] = [
            'id' => $movie['id'],
            'title' => $movie['title'],
            'description' => $movie['overview'] ?: 'Описание отсутствует',
            'poster' => 'https://image.tmdb.org/t/p/w500' . ($movie['poster_path'] ?: ''),
            'year' => substr($movie['release_date'] ?? '', 0, 4),
            'videoUrl' => ''
        ];
    }
    
    $result = [
        'success' => true,
        'data' => $movies
    ];
    
    setCache($cacheFile, $result);
    return $result;
}

function getMovieDetails($id) {
    $url = 'https://api.themoviedb.org/3/movie/' . $id . '?' . http_build_query([
        'api_key' => $GLOBALS['API_KEY'],
        'language' => 'ru-RU'
    ]);
    
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    return [
        'success' => true,
        'data' => [
            'id' => $data['id'],
            'title' => $data['title'],
            'description' => $data['overview'],
            'poster' => 'https://image.tmdb.org/t/p/w500' . ($data['poster_path'] ?: ''),
            'backdrop' => 'https://image.tmdb.org/t/p/w1280' . ($data['backdrop_path'] ?: ''),
            'rating' => $data['vote_average'],
            'year' => substr($data['release_date'] ?? '', 0, 4),
            'runtime' => $data['runtime'],
            'genres' => array_column($data['genres'] ?? [], 'name'),
            'videoUrl' => '' // Ссылка на видео
        ]
    ];
}

// ============================================
// Функции кэширования
// ============================================

function getCacheFile($key) {
    $dir = $GLOBALS['CACHE_DIR'];
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir . md5($key) . '.json';
}

function getCached($file) {
    if (!file_exists($file)) {
        return null;
    }
    
    if (time() - filemtime($file) > $GLOBALS['CACHE_TIME']) {
        return null;
    }
    
    return json_decode(file_get_contents($file), true);
}

function setCache($file, $data) {
    file_put_contents($file, json_encode($data));
}
?>
