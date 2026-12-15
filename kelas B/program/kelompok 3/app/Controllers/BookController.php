<?php
class BookController {
    private $bookModel;
    private $loanModel;

    public function __construct() {
        $db = (new Database())->getConnection();
        $this->bookModel = new BookModel($db);
        $this->loanModel = new LoanModel($db);
    }

    public function index() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'mahasiswa') {
            header("Location: /shelfthree/public/login");
            exit;
        }

        $userId = $_SESSION['user']['id'];
        $keyword = trim($_GET['search'] ?? '');
        $books = $this->bookModel->getAll($keyword);

        $isSuspended = $this->loanModel->isUserSuspended($userId);
        $activeBookId = $this->loanModel->getActiveBookId($userId);
        $activeLoanCount = count($activeBookId);

        require_once __DIR__ . '/../Views/books/index.php';
    }
}
