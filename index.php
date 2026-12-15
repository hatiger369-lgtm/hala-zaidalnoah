
<?php
include 'db.php';

$conn->query("ALTER TABLE books MODIFY photo VARCHAR(255) NOT NULL");

$uploadDir = 'uploads/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// إضافة كتب تجريبية عند فتح المكتبة لأول مرة
$countResult = $conn->query("SELECT COUNT(*) AS total FROM books");
$count = $countResult->fetch_assoc()['total'];

if ($count == 0) {
    $samples = [
        [
            'هاري بوتر وحجر الفيلسوف',
            'ج. ك. رولينغ',
            'خيال ومغامرة',
            1997,
            'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=500'
        ],
        [
            'الأمير الصغير',
            'أنطوان دو سانت إكزوبيري',
            'أدب وخيال',
            1943,
            'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=500'
        ],
        [
            'أليس في بلاد العجائب',
            'لويس كارول',
            'خيال ومغامرة',
            1865,
            'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=500'
        ],
        [
            'حول العالم في ثمانين يوماً',
            'جول فيرن',
            'مغامرة',
            1873,
            'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=500'
        ]
    ];

    $stmt = $conn->prepare(
        "INSERT INTO books (book_name, author, category, publish_year, photo)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($samples as $book) {
        $stmt->bind_param(
            "sssis",
            $book[0],
            $book[1],
            $book[2],
            $book[3],
            $book[4]
        );
        $stmt->execute();
    }

    $stmt->close();
}

// معالجة إضافة كتاب جديد
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $bookName = trim($_POST['book_name']);
    $author = trim($_POST['author']);
    $category = trim($_POST['category']);
    $publishYear = (int) $_POST['publish_year'];

    if (
        !empty($bookName) &&
        !empty($author) &&
        !empty($category) &&
        $publishYear > 0 &&
        isset($_FILES['photo']) &&
        $_FILES['photo']['error'] == 0
    ) {

        $imageInfo = getimagesize($_FILES['photo']['tmp_name']);

        if ($imageInfo !== false) {

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $imageType = $imageInfo['mime'];

            if (isset($allowedTypes[$imageType])) {

                $extension = $allowedTypes[$imageType];
                $fileName = uniqid('book_', true) . '.' . $extension;
                $destination = $uploadDir . $fileName;

                if (move_uploaded_file(
                    $_FILES['photo']['tmp_name'],
                    $destination
                )) {

                    $stmt = $conn->prepare(
                        "INSERT INTO books
                        (book_name, author, category, publish_year, photo)
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "sssis",
                        $bookName,
                        $author,
                        $category,
                        $publishYear,
                        $destination
                    );

                    if ($stmt->execute()) {
                        header("Location: " . $_SERVER['PHP_SELF']);
                        exit;
                    } else {
                        $message = "حدث خطأ أثناء حفظ الكتاب.";
                    }

                    $stmt->close();

                } else {
                    $message = "تعذر رفع الصورة.";
                }

            } else {
                $message = "صيغة الصورة غير مدعومة. استخدمي JPG أو PNG أو WEBP.";
            }

        } else {
            $message = "الملف المختار ليس صورة صحيحة.";
        }

    } else {
        $message = "يرجى تعبئة جميع الحقول واختيار صورة.";
    }
}

// جلب الكتب من قاعدة البيانات
$result = $conn->query("SELECT * FROM books ORDER BY book_id DESC");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>مكتبة هلا</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Tahoma, Arial, sans-serif;
            background: #f4f2fa;
            color: #25213a;
        }

        /* رأس الصفحة */

        header {
            background: linear-gradient(120deg, #171b3d, #34305f);
            color: white;
            padding: 25px 7%;
            border-bottom: 4px solid #d9b66f;
        }

        .header-content {
            max-width: 1200px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .logo {
            font-size: 27px;
            font-weight: bold;
            color: #f1d58f;
        }

        .owner {
            color: #eee7ff;
            font-size: 15px;
        }

        /* المحتوى الرئيسي */

        .wrapper {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 330px 1fr;
            gap: 28px;
            align-items: start;
        }

        /* نموذج الإضافة */

        .panel-form {
            background: white;
            padding: 25px;
            border-radius: 15px;
            border-top: 5px solid #7664a8;
            box-shadow: 0 5px 20px rgba(35, 28, 67, 0.08);
        }

        .panel-form h2 {
            color: #403568;
            font-size: 21px;
            margin-bottom: 22px;
        }

        .field-group {
            margin-bottom: 17px;
        }

        .field-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #403568;
        }

        .field-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d9d4e7;
            border-radius: 8px;
            font-size: 14px;
            background: #fcfbff;
        }

        .field-group input:focus {
            outline: none;
            border-color: #7664a8;
        }

        .btn-submit {
            width: 100%;
            padding: 13px;
            background: #403568;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-submit:hover {
            background: #7664a8;
        }

        .message {
            background: #fff0f0;
            color: #a52a2a;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        /* قسم الكتب */

        .books-section h2 {
            color: #403568;
            font-size: 24px;
            margin-bottom: 22px;
        }

        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 20px;
        }

        .item-box {
            background: white;
            border-radius: 13px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(35, 28, 67, 0.07);
            transition: transform 0.2s;
        }

        .item-box:hover {
            transform: translateY(-5px);
        }

        .item-box img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
            background: #e8e3f1;
        }

        .item-details {
            padding: 16px;
        }

        .item-details h3 {
            color: #30264f;
            font-size: 16px;
            margin-bottom: 12px;
            line-height: 1.7;
        }

        .item-details p {
            color: #716b82;
            font-size: 13px;
            margin-bottom: 9px;
        }

        .category {
            display: inline-block;
            background: #eeeafa;
            color: #594b83;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            margin-top: 3px;
        }

        .empty-state {
            grid-column: 1 / -1;
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 13px;
            color: #716b82;
        }

        /* أسفل الصفحة */

        footer {
            text-align: center;
            padding: 22px;
            margin-top: 40px;
            background: #171b3d;
            color: #e9d9aa;
            font-size: 13px;
        }

        @media (max-width: 800px) {
            .wrapper {
                grid-template-columns: 1fr;
            }

            .header-content {
                justify-content: center;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="header-content">
        <div class="logo">📚 مكتبة هلا</div>
        <div class="owner">إعداد وتصميم: هلا</div>
    </div>
</header>

<main class="wrapper">

    <!-- نموذج إضافة كتاب -->

    <aside class="panel-form">

        <h2>✦ إضافة كتاب جديد</h2>

        <?php if (!empty($message)): ?>
            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="field-group">
                <label for="book_name">اسم الكتاب</label>
                <input
                    type="text"
                    id="book_name"
                    name="book_name"
                    placeholder="اكتبي اسم الكتاب"
                    required
                >
            </div>

            <div class="field-group">
                <label for="author">اسم المؤلف</label>
                <input
                    type="text"
                    id="author"
                    name="author"
                    placeholder="اكتبي اسم المؤلف"
                    required
                >
            </div>

            <div class="field-group">
                <label for="category">التصنيف</label>
                <input
                    type="text"
                    id="category"
                    name="category"
                    placeholder="مثال: خيال ومغامرة"
                    required
                >
            </div>

            <div class="field-group">
                <label for="publish_year">سنة النشر</label>
                <input
                    type="number"
                    id="publish_year"
                    name="publish_year"
                    placeholder="مثال: 1997"
                    min="1"
                    required
                >
            </div>

            <div class="field-group">
                <label for="photo">صورة غلاف الكتاب</label>
                <input
                    type="file"
                    id="photo"
                    name="photo"
                    accept="image/jpeg,image/png,image/webp"
                    required
                >
            </div>

            <button type="submit" class="btn-submit">
                + إضافة الكتاب
            </button>

        </form>

    </aside>

    <!-- عرض الكتب -->

    <section class="books-section">

        <h2>✦ الكتب الموجودة في المكتبة</h2>

        <div class="items-grid">

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <article class="item-box">

                        <img
                            src="<?= htmlspecialchars($row['photo']) ?>"
                            alt="<?= htmlspecialchars($row['book_name']) ?>"
                        >

                        <div class="item-details">

                            <h3>
                                <?= htmlspecialchars($row['book_name']) ?>
                            </h3>

                            <p>
                                المؤلف:
                                <?= htmlspecialchars($row['author']) ?>
                            </p>

                            <p>
                                سنة النشر:
                                <?= htmlspecialchars($row['publish_year']) ?>
                            </p>

                            <span class="category">
                                <?= htmlspecialchars($row['category']) ?>
                            </span>

                        </div>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-state">
                    لا توجد كتب في المكتبة حتى الآن.
                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<footer>
    مكتبة هلا © 2026
</footer>

</body>
</html>
