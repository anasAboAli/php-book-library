<?php
session_start();

/* =========================
   Data
========================= */
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ["id"=>1,"title"=>"Clean Code","author"=>"Robert Martin","genre"=>"Technology","year"=>2008,"pages"=>464],
        ["id"=>2,"title"=>"1984","author"=>"George Orwell","genre"=>"Fiction","year"=>1949,"pages"=>328],
        ["id"=>3,"title"=>"Sapiens","author"=>"Yuval Noah","genre"=>"History","year"=>2011,"pages"=>443],
    ];
}

$books = $_SESSION['books'];
$errors = [];
$submittedData = [];

/* =========================
   DELETE
========================= */
if (isset($_POST['delete_id'])) {
    $id = $_POST['delete_id'];

    $books = array_filter($books, fn($b) => $b['id'] != $id);
    $_SESSION['books'] = array_values($books);

    header("Location: index.php");
    exit;
}

/* =========================
   SEARCH
========================= */
$search = $_GET['search'] ?? '';

if ($search) {
    $books = array_filter($books, function($b) use ($search) {
        return stripos($b['title'], $search) !== false ||
               stripos($b['author'], $search) !== false;
    });
}

/* =========================
   SORTING
========================= */
$sort = $_GET['sort'] ?? '';

if ($sort) {
    usort($books, function($a, $b) use ($sort) {
        return $a[$sort] <=> $b[$sort];
    });
}

/* =========================
   EDIT
========================= */
$editMode = false;
if (isset($_GET['edit_id'])) {
    foreach ($_SESSION['books'] as $b) {
        if ($b['id'] == $_GET['edit_id']) {
            $editMode = true;
            $submittedData = $b;
        }
    }
}

/* =========================
   POST (ADD / UPDATE)
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['delete_id'])) {

    $title = htmlspecialchars(trim($_POST['title']));
    $author = htmlspecialchars(trim($_POST['author']));
    $genre = htmlspecialchars(trim($_POST['genre']));
    $year = htmlspecialchars(trim($_POST['year']));
    $pages = htmlspecialchars(trim($_POST['pages']));

    $submittedData = $_POST;

    if (!$title || strlen($title)<3 || strlen($title)>120)
        $errors['title'] = "Title invalid";

    if (!$author || str_word_count($author)<2)
        $errors['author'] = "Author must be 2 words";

    if (!in_array($genre,$genres))
        $errors['genre'] = "Invalid genre";

    if (!is_numeric($year) || strlen($year)!=4 || $year<1000 || $year>date("Y"))
        $errors['year'] = "Invalid year";

    if (!is_numeric($pages) || $pages<=0)
        $errors['pages'] = "Invalid pages";

    if (empty($errors)) {

        if ($editMode) {
            foreach ($_SESSION['books'] as &$b) {
                if ($b['id'] == $_GET['edit_id']) {
                    $b['title']=$title;
                    $b['author']=$author;
                    $b['genre']=$genre;
                    $b['year']=$year;
                    $b['pages']=$pages;
                }
            }
        } else {
            $max = 0;
            foreach ($_SESSION['books'] as $b)
                if ($b['id']>$max) $max=$b['id'];

            $_SESSION['books'][] = [
                "id"=>$max+1,
                "title"=>$title,
                "author"=>$author,
                "genre"=>$genre,
                "year"=>$year,
                "pages"=>$pages
            ];
        }

        $_SESSION['success'] = "Saved!";
        header("Location: index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
<div class="container mt-4">
<div class="row">

<!-- FORM -->
<div class="col-md-4">

<?php if(isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
    <button class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if($errors): ?>
<div class="alert alert-danger">Fix errors</div>
<?php endif; ?>

<form method="POST">

<input name="title" class="form-control mb-2 <?=isset($errors['title'])?'is-invalid':''?>" placeholder="Title"
value="<?= $submittedData['title'] ?? '' ?>">
<div class="invalid-feedback"><?= $errors['title'] ?? '' ?></div>

<input name="author" class="form-control mb-2 <?=isset($errors['author'])?'is-invalid':''?>" placeholder="Author"
value="<?= $submittedData['author'] ?? '' ?>">
<div class="invalid-feedback"><?= $errors['author'] ?? '' ?></div>

<select name="genre" class="form-control mb-2 <?=isset($errors['genre'])?'is-invalid':''?>">
<option value="">Select</option>
<?php foreach($genres as $g): ?>
<option <?=($submittedData['genre']??'')==$g?'selected':''?>><?= $g ?></option>
<?php endforeach; ?>
</select>

<input name="year" class="form-control mb-2" placeholder="Year" value="<?= $submittedData['year'] ?? '' ?>">
<input name="pages" class="form-control mb-2" placeholder="Pages" value="<?= $submittedData['pages'] ?? '' ?>">

<button class="btn btn-primary"><?= $editMode ? "Update" : "Add" ?></button>
</form>

</div>

<!-- TABLE -->
<div class="col-md-8">

<!-- SEARCH -->
<form method="GET" class="mb-3">
<input name="search" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
</form>

<table class="table table-striped table-hover table-bordered">
<thead>
<tr>
<th><a href="?sort=id">#</a></th>
<th><a href="?sort=title">Title</a></th>
<th><a href="?sort=author">Author</a></th>
<th><a href="?sort=genre">Genre</a></th>
<th><a href="?sort=year">Year</a></th>
<th><a href="?sort=pages">Pages</a></th>
<th>Action</th>
</tr>
</thead>

<tbody>
<?php foreach($books as $b): ?>
<tr>
<td><?= $b['id'] ?></td>
<td><?= htmlspecialchars($b['title']) ?></td>
<td><?= htmlspecialchars($b['author']) ?></td>
<td><?= htmlspecialchars($b['genre']) ?></td>
<td><?= $b['year'] ?></td>
<td><?= $b['pages'] ?></td>
<td>
<a href="?edit_id=<?= $b['id'] ?>" class="btn btn-warning btn-sm">Edit</a>

<!-- DELETE BUTTON -->
<button class="btn btn-danger btn-sm" data-bs-toggle="modal"
data-bs-target="#deleteModal<?= $b['id'] ?>">
Delete
</button>

<!-- MODAL -->
<div class="modal fade" id="deleteModal<?= $b['id'] ?>">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title">Confirm Delete</h5>
<button class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
Are you sure you want to delete this book?
</div>

<div class="modal-footer">
<form method="POST">
<input type="hidden" name="delete_id" value="<?= $b['id'] ?>">
<button class="btn btn-danger">Yes, Delete</button>
</form>
<button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
</div>

</div>
</div>
</div>

</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>