<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class TaxonomyController extends Controller
{
    public function getMajors(Request $request): void
    {
        $sql = "SELECT id, code, name, description, is_active FROM academic_majors WHERE is_active = 1 ORDER BY name ASC";
        $majors = Database::query($sql);
        Response::success($majors);
    }

    public function getCourses(Request $request): void
    {
        $sql = "SELECT c.id, c.major_id, c.code, c.name, c.description, c.semester_order, c.is_active,
                       m.code AS major_code, m.name AS major_name
                FROM courses c
                JOIN academic_majors m ON c.major_id = m.id
                WHERE c.is_active = 1 AND m.is_active = 1
                ORDER BY m.name ASC, c.semester_order ASC, c.name ASC";
        $courses = Database::query($sql);
        Response::success($courses);
    }

    public function getTree(Request $request): void
    {
        $includeInactive = $request->getQuery('include_inactive') === '1';
        $majorWhere = $includeInactive ? '' : 'WHERE is_active = 1';
        $courseWhere = $includeInactive ? '' : 'WHERE is_active = 1';

        $majors = Database::query("SELECT id, code, name, description, is_active FROM academic_majors {$majorWhere} ORDER BY id ASC");
        $courses = Database::query("SELECT id, major_id, code, name, description, semester_order, is_active FROM courses {$courseWhere} ORDER BY semester_order ASC, id ASC");
        $chapters = Database::query("SELECT id, course_id, chapter_number, title, description FROM chapters ORDER BY chapter_number ASC, id ASC");

        $chaptersByCourse = [];
        foreach ($chapters as $ch) {
            $chaptersByCourse[(int)$ch['course_id']][] = $ch;
        }

        $coursesByMajor = [];
        foreach ($courses as &$co) {
            $co['chapters'] = $chaptersByCourse[(int)$co['id']] ?? [];
            $coursesByMajor[(int)$co['major_id']][] = $co;
        }
        unset($co);

        foreach ($majors as &$m) {
            $m['courses'] = $coursesByMajor[(int)$m['id']] ?? [];
        }
        unset($m);

        Response::success([
            'majors'  => $majors,
            'courses' => $courses,
        ]);
    }

    public function getCoursesByMajor(Request $request, array $params): void
    {
        $majorId = (int)($params['major_id'] ?? 0);
        $sql = "SELECT id, major_id, code, name, description, semester_order 
                FROM courses 
                WHERE major_id = :mid AND is_active = 1 
                ORDER BY semester_order ASC, name ASC";
        $courses = Database::query($sql, ['mid' => $majorId]);
        Response::success($courses);
    }

    public function getChaptersByCourse(Request $request, array $params): void
    {
        $courseId = (int)($params['course_id'] ?? 0);
        $sql = "SELECT id, course_id, chapter_number, title, description 
                FROM chapters 
                WHERE course_id = :cid 
                ORDER BY chapter_number ASC";
        $chapters = Database::query($sql, ['cid' => $courseId]);
        Response::success($chapters);
    }

    public function createMajor(Request $request): void
    {
        $admin = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'code' => 'required|min:2|max:20',
            'name' => 'required|min:2|max:150',
        ]);

        $code = strtoupper(trim($body['code']));
        $dup = Database::queryOne("SELECT id FROM academic_majors WHERE code = :c LIMIT 1", ['c' => $code]);
        if ($dup) {
            Response::unprocessable(['code' => "Mã ngành '{$code}' đã tồn tại."]);
        }

        Database::execute(
            "INSERT INTO academic_majors (code, name, description, is_active, created_by)
             VALUES (:code, :name, :desc, 1, :uid)",
            [
                'code' => $code,
                'name' => trim($body['name']),
                'desc' => !empty($body['description']) ? trim($body['description']) : null,
                'uid'  => $admin['id'],
            ]
        );
        $id = (int)Database::lastInsertId();
        $this->logTaxonomyChange($admin['id'], $request->getIp(), 'CREATE_MAJOR', ['major_id' => $id, 'code' => $code]);

        $major = Database::queryOne("SELECT * FROM academic_majors WHERE id = :id", ['id' => $id]);
        Response::created($major, "Đã tạo ngành học '{$major['name']}'.");
    }

    public function toggleMajor(Request $request, array $params): void
    {
        $admin = $request->getUser();
        $id = (int)($params['id'] ?? 0);
        $major = Database::queryOne("SELECT * FROM academic_majors WHERE id = :id", ['id' => $id]);
        if (!$major) {
            Response::notFound('Không tìm thấy ngành học.');
        }

        $nextState = ((int)$major['is_active'] === 1) ? 0 : 1;
        Database::execute("UPDATE academic_majors SET is_active = :st WHERE id = :id", ['st' => $nextState, 'id' => $id]);
        $this->logTaxonomyChange($admin['id'], $request->getIp(), 'TOGGLE_MAJOR', ['major_id' => $id, 'is_active' => $nextState]);

        Response::success(['is_active' => $nextState], $nextState ? 'Đã kích hoạt ngành học.' : 'Đã ẩn ngành học.');
    }

    public function createCourse(Request $request): void
    {
        $admin = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'major_id' => 'required|integer',
            'code'     => 'required|min:2|max:30',
            'name'     => 'required|min:2|max:180',
        ]);

        $major = Database::queryOne("SELECT id FROM academic_majors WHERE id = :id", ['id' => (int)$body['major_id']]);
        if (!$major) {
            Response::notFound('Ngành học không tồn tại.');
        }

        $code = strtoupper(trim($body['code']));
        $dup = Database::queryOne("SELECT id FROM courses WHERE code = :c LIMIT 1", ['c' => $code]);
        if ($dup) {
            Response::unprocessable(['code' => "Mã môn học '{$code}' đã tồn tại."]);
        }

        $semester = !empty($body['semester_order']) ? max(1, (int)$body['semester_order']) : 1;
        Database::execute(
            "INSERT INTO courses (major_id, code, name, description, semester_order, is_active, created_by)
             VALUES (:mid, :code, :name, :desc, :sem, 1, :uid)",
            [
                'mid'  => (int)$body['major_id'],
                'code' => $code,
                'name' => trim($body['name']),
                'desc' => !empty($body['description']) ? trim($body['description']) : null,
                'sem'  => $semester,
                'uid'  => $admin['id'],
            ]
        );
        $id = (int)Database::lastInsertId();
        $this->logTaxonomyChange($admin['id'], $request->getIp(), 'CREATE_COURSE', ['course_id' => $id, 'code' => $code]);

        $course = Database::queryOne("SELECT * FROM courses WHERE id = :id", ['id' => $id]);
        Response::created($course, "Đã mở môn học '{$course['code']} - {$course['name']}'.");
    }

    public function toggleCourse(Request $request, array $params): void
    {
        $admin = $request->getUser();
        $id = (int)($params['id'] ?? 0);
        $course = Database::queryOne("SELECT * FROM courses WHERE id = :id", ['id' => $id]);
        if (!$course) {
            Response::notFound('Không tìm thấy môn học.');
        }

        $nextState = ((int)$course['is_active'] === 1) ? 0 : 1;
        Database::execute("UPDATE courses SET is_active = :st WHERE id = :id", ['st' => $nextState, 'id' => $id]);
        $this->logTaxonomyChange($admin['id'], $request->getIp(), 'TOGGLE_COURSE', ['course_id' => $id, 'is_active' => $nextState]);

        Response::success(['is_active' => $nextState], $nextState ? 'Đã kích hoạt môn học.' : 'Đã tạm ẩn môn học.');
    }

    public function createChapter(Request $request): void
    {
        $admin = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'course_id'      => 'required|integer',
            'chapter_number' => 'required|integer',
            'title'          => 'required|min:2|max:200',
        ]);

        $course = Database::queryOne("SELECT id FROM courses WHERE id = :id", ['id' => (int)$body['course_id']]);
        if (!$course) {
            Response::notFound('Môn học không tồn tại.');
        }

        Database::execute(
            "INSERT INTO chapters (course_id, chapter_number, title, description)
             VALUES (:cid, :num, :title, :desc)",
            [
                'cid'   => (int)$body['course_id'],
                'num'   => max(1, (int)$body['chapter_number']),
                'title' => trim($body['title']),
                'desc'  => !empty($body['description']) ? trim($body['description']) : null,
            ]
        );
        $id = (int)Database::lastInsertId();
        $this->logTaxonomyChange($admin['id'], $request->getIp(), 'CREATE_CHAPTER', ['chapter_id' => $id]);

        $chapter = Database::queryOne("SELECT * FROM chapters WHERE id = :id", ['id' => $id]);
        Response::created($chapter, "Đã thêm Chương {$chapter['chapter_number']}: {$chapter['title']}.");
    }

    private function logTaxonomyChange(int $adminId, string $ip, string $action, array $details): void
    {
        Database::execute(
            "INSERT INTO system_logs (user_id, action, ip_address, details) VALUES (:uid, :act, :ip, :det)",
            [
                'uid' => $adminId,
                'act' => $action,
                'ip'  => $ip,
                'det' => json_encode($details, JSON_UNESCAPED_UNICODE),
            ]
        );
    }
}
