<?php
require_once __DIR__ . '/../config/database.php';

class GolfCourse {
    private $conn;
    private $table_name = "golf_courses";
    private $holes_table = "course_holes";

    public $id;
    public $external_id;
    public $name;
    public $country;
    public $state;
    public $city;
    public $address;
    public $latitude;
    public $longitude;
    public $phone;
    public $website;
    public $total_holes;
    public $data_source;
    public $data_quality_score;
    public $osm_id;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function searchCourses($query = '', $country = '', $state = '', $city = '', $limit = 20) {
        $sql = "SELECT * FROM " . $this->table_name . " WHERE 1=1";
        $params = [];

        if (!empty($query)) {
            $sql .= " AND (name LIKE :query OR city LIKE :query OR address LIKE :query)";
            $params[':query'] = '%' . $query . '%';
        }

        if (!empty($country)) {
            $sql .= " AND country LIKE :country";
            $params[':country'] = '%' . $country . '%';
        }

        if (!empty($state)) {
            $sql .= " AND state LIKE :state";
            $params[':state'] = '%' . $state . '%';
        }

        if (!empty($city)) {
            $sql .= " AND city LIKE :city";
            $params[':city'] = '%' . $city . '%';
        }

        $sql .= " ORDER BY name LIMIT :limit";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByExternalId($external_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE external_id = :external_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':external_id', $external_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function saveCourse($course_data) {
        $external_id = $course_data['id'] ?? null;
        $existing = null;

        if ($external_id) {
            $existing = $this->getByExternalId($external_id);
        }

        if ($existing) {
            return $this->updateCourse($existing['id'], $course_data);
        } else {
            return $this->insertCourse($course_data);
        }
    }

    private function insertCourse($course_data) {
        $query = "INSERT INTO " . $this->table_name . "
                 (external_id, name, country, state, city, address, latitude, longitude, phone, website, email, total_holes, data_source, osm_id)
                 VALUES (:external_id, :name, :country, :state, :city, :address, :latitude, :longitude, :phone, :website, :email, :total_holes, :data_source, :osm_id)";

        $stmt = $this->conn->prepare($query);

        $external_id = $course_data['id'] ?? null;
        $name = mb_substr($course_data['name'] ?? '', 0, 255);
        $country = mb_substr($course_data['country'] ?? '', 0, 100);
        $state = mb_substr($course_data['state'] ?? '', 0, 100);
        $city = mb_substr($course_data['city'] ?? '', 0, 100);
        $address = $course_data['address'] ?? '';
        $latitude = $course_data['latitude'] ?? null;
        $longitude = $course_data['longitude'] ?? null;
        $phone = isset($course_data['phone']) ? mb_substr($course_data['phone'], 0, 50) : null;
        $website = isset($course_data['website']) ? mb_substr($course_data['website'], 0, 255) : null;
        $email = isset($course_data['email']) ? mb_substr($course_data['email'], 0, 255) : null;
        $total_holes = $course_data['total_holes'] ?? null;
        $data_source = $course_data['data_source'] ?? null;
        $osm_id = $course_data['osm_id'] ?? null;

        $stmt->bindParam(':external_id', $external_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':country', $country);
        $stmt->bindParam(':state', $state);
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':latitude', $latitude);
        $stmt->bindParam(':longitude', $longitude);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':website', $website);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':total_holes', $total_holes);
        $stmt->bindParam(':data_source', $data_source);
        $stmt->bindParam(':osm_id', $osm_id);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    private function updateCourse($id, $course_data) {
        $query = "UPDATE " . $this->table_name . "
                 SET name = :name, country = :country, state = :state, city = :city,
                     address = :address, latitude = :latitude, longitude = :longitude,
                     phone = :phone, website = :website, email = :email,
                     total_holes = :total_holes, data_source = :data_source, osm_id = :osm_id,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        $name = mb_substr($course_data['name'] ?? '', 0, 255);
        $country = mb_substr($course_data['country'] ?? '', 0, 100);
        $state = mb_substr($course_data['state'] ?? '', 0, 100);
        $city = mb_substr($course_data['city'] ?? '', 0, 100);
        $address = $course_data['address'] ?? '';
        $latitude = $course_data['latitude'] ?? null;
        $longitude = $course_data['longitude'] ?? null;
        $phone = isset($course_data['phone']) ? mb_substr($course_data['phone'], 0, 50) : null;
        $website = isset($course_data['website']) ? mb_substr($course_data['website'], 0, 255) : null;
        $email = isset($course_data['email']) ? mb_substr($course_data['email'], 0, 255) : null;
        $total_holes = $course_data['total_holes'] ?? null;
        $data_source = $course_data['data_source'] ?? null;
        $osm_id = $course_data['osm_id'] ?? null;

        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':country', $country);
        $stmt->bindParam(':state', $state);
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':latitude', $latitude);
        $stmt->bindParam(':longitude', $longitude);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':website', $website);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':total_holes', $total_holes);
        $stmt->bindParam(':data_source', $data_source);
        $stmt->bindParam(':osm_id', $osm_id);

        if ($stmt->execute()) {
            return $id;
        }

        return false;
    }

    public function getCourseHoles($course_id) {
        $query = "SELECT * FROM " . $this->holes_table . " WHERE course_id = :course_id ORDER BY hole_number";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveHoles($course_id, $holes_data) {
        $this->conn->beginTransaction();

        try {
            // Cancella buche esistenti
            $delete_query = "DELETE FROM " . $this->holes_table . " WHERE course_id = :course_id";
            $delete_stmt = $this->conn->prepare($delete_query);
            $delete_stmt->bindParam(':course_id', $course_id);
            $delete_stmt->execute();

            // Inserisci nuove buche
            $insert_query = "INSERT INTO " . $this->holes_table . "
                           (course_id, hole_number, par, yards, meters, handicap_index)
                           VALUES (:course_id, :hole_number, :par, :yards, :meters, :handicap_index)";
            $insert_stmt = $this->conn->prepare($insert_query);

            foreach ($holes_data as $hole) {
                $hole_number = $hole['hole_number'];
                $par = $hole['par'];
                $yards = $hole['yards'] ?? null;
                $meters = $hole['meters'] ?? null;
                $handicap_index = $hole['handicap'] ?? null;

                $insert_stmt->bindParam(':course_id', $course_id);
                $insert_stmt->bindParam(':hole_number', $hole_number);
                $insert_stmt->bindParam(':par', $par);
                $insert_stmt->bindParam(':yards', $yards);
                $insert_stmt->bindParam(':meters', $meters);
                $insert_stmt->bindParam(':handicap_index', $handicap_index);
                $insert_stmt->execute();
            }

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }

    public function findByOsmId($osm_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE osm_id = :osm_id OR external_id = :external_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':osm_id', $osm_id);
        $stmt->bindParam(':external_id', $osm_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findDuplicateByProximity($name, $lat, $lng, $threshold_km = 1) {
        $query = "SELECT *,
                  (6371 * acos(cos(radians(:lat)) * cos(radians(latitude)) *
                   cos(radians(longitude) - radians(:lng)) +
                   sin(radians(:lat)) * sin(radians(latitude)))) AS distance
                  FROM " . $this->table_name . "
                  WHERE latitude IS NOT NULL AND longitude IS NOT NULL
                  HAVING distance < :threshold
                  ORDER BY distance
                  LIMIT 5";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':lat', $lat);
        $stmt->bindParam(':lng', $lng);
        $stmt->bindParam(':threshold', $threshold_km);
        $stmt->execute();

        $nearby = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($nearby as $course) {
            $similarity = 0;
            similar_text(strtolower($name), strtolower($course['name']), $similarity);
            if ($similarity > 70) {
                return $course;
            }
        }

        return null;
    }

    public function updateFieldsIfEmpty($id, $fields) {
        // Limiti colonne DB
        $limits = ['name' => 255, 'country' => 100, 'state' => 100, 'city' => 100, 'phone' => 50, 'website' => 255, 'email' => 255, 'osm_id' => 100, 'data_source' => 50];

        $sets = [];
        $params = [':id' => $id];

        foreach ($fields as $column => $value) {
            if ($value !== null && $value !== '') {
                if (isset($limits[$column])) {
                    $value = mb_substr($value, 0, $limits[$column]);
                }
                $sets[] = "$column = COALESCE(NULLIF($column, ''), :$column)";
                $params[":$column"] = $value;
            }
        }

        if (empty($sets)) {
            return false;
        }

        $query = "UPDATE " . $this->table_name . " SET " . implode(', ', $sets) . ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        return $stmt->execute();
    }

    public function getCoursesWithoutState($limit = 500, $offset = 0) {
        $query = "SELECT id, name, latitude, longitude, country FROM " . $this->table_name . "
                  WHERE (state IS NULL OR state = '') AND latitude IS NOT NULL AND longitude IS NOT NULL
                  ORDER BY id LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCoursesWithBadNames() {
        $query = "SELECT id, name, latitude, longitude, country FROM " . $this->table_name . "
                  WHERE name REGEXP '^[0-9]+$' OR CHAR_LENGTH(name) < 3
                  ORDER BY id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchNearby($latitude, $longitude, $radius_km = 50, $limit = 20) {
        $query = "SELECT *,
                  (6371 * acos(cos(radians(:lat)) * cos(radians(latitude)) *
                   cos(radians(longitude) - radians(:lng)) +
                   sin(radians(:lat)) * sin(radians(latitude)))) AS distance
                  FROM " . $this->table_name . "
                  WHERE latitude IS NOT NULL AND longitude IS NOT NULL
                  HAVING distance < :radius
                  ORDER BY distance
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':lat', $latitude);
        $stmt->bindParam(':lng', $longitude);
        $stmt->bindParam(':radius', $radius_km);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>