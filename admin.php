        .attachment-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-start;
        }
        
        /* ファイル管理の新しいスタイル */
        .file-management-section {
            border-top: 1px solid #e9ecef;
            padding-top: 20px;
            margin-top: 20px;
        }
        
        .attachment-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .attachment-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #6c757d;
            transition: all 0.3s ease;
        }
        
        .attachment-item:hover {
            background: #e9ecef;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .attachment-item.file-image { border-left-color: #28a745; }
        .attachment-item.file-pdf { border-left-color: #dc3545; }
        .attachment-item.file-word { border-left-color: #0066cc; }
        .attachment-item.file-excel { border-left-color: #00b050; }
        
        .attachment-info {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
        }
        
        .attachment-info i {
            font-size: 18px;
            color: #6c757d;
        }
        
        .file-details {
            display: flex;
            flex-direction: column;
        }
        
        .file-name {
            color: #495057;
            text-decoration: none;
            font-weight: 500;
            font-size: 13px;
        }
        
        .file-name:hover {
            color: #667eea;
            text-decoration: underline;
        }
        
        .file-type {
            color: #6c757d;
            font-size: 11px;
        }
        
        .attachment-actions {
            display: flex;
            gap: 5px;
        }
        
        .btn-icon {
            background: none;
            border: none;
            padding: 6px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 12px;
        }
        
        .btn-view { color: #17a2b8; }
        .btn-view:hover { background: rgba(23, 162, 184, 0.1); }
        
        .btn-download { color: #28a745; }
        .btn-download:hover { background: rgba(40, 167, 69, 0.1); }
        
        .btn-delete { color: #dc3545; }
        .btn-delete:hover { background: rgba(220, 53, 69, 0.1); }
        
        .file-upload-container {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .file-upload-area {
            padding: 30px 20px;
            text-align: center;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-upload-area:hover {
            background: rgba(102, 126, 234, 0.05);
            border-color: #667eea;
        }
        
        .file-uploa<?php
// ファイル名称: admin.php
// 生成日時: 2025-09-26

require_once 'config.php';

// ログイン確認
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// アクション処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $notice_id = $_POST['notice_id'] ?? 0;
    
    switch ($action) {
        case 'delete':
            try {
                // 添付ファイルを削除
                $stmt = $pdo->prepare("SELECT file_path FROM notice_attachments WHERE notice_id = ?");
                $stmt->execute([$notice_id]);
                $attachments = $stmt->fetchAll();
                
                foreach ($attachments as $attachment) {
                    if (file_exists($attachment['file_path'])) {
                        unlink($attachment['file_path']);
                    }
                }
                
                // 投稿削除
                $stmt = $pdo->prepare("DELETE FROM notices WHERE id = ?");
                $stmt->execute([$notice_id]);
                $message = '投稿を削除しました。';
            } catch (PDOException $e) {
                $error = '削除に失敗しました。';
            }
            break;
            
        case 'toggle_visibility':
            try {
                $stmt = $pdo->prepare("UPDATE notices SET is_visible = !is_visible WHERE id = ?");
                $stmt->execute([$notice_id]);
                $message = '表示設定を変更しました。';
            } catch (PDOException $e) {
                $error = '設定変更に失敗しました。';
            }
            break;
            
        case 'update':
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $importance = $_POST['importance'] ?? 'notice';
            $display_start = $_POST['display_start'] ?? null;
            $display_end = $_POST['display_end'] ?? null;
            $is_visible = isset($_POST['is_visible']) ? 1 : 0;
            
            if (empty($title) || empty($content)) {
                $error = 'タイトルと内容は必須項目です。';
            } else {
                try {
                    $stmt = $pdo->prepare("
                        UPDATE notices 
                        SET title = ?, content = ?, importance = ?, 
                            display_start = ?, display_end = ?, is_visible = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $title,
                        $content,
                        $importance,
                        empty($display_start) ? null : $display_start,
                        empty($display_end) ? null : $display_end,
                        $is_visible,
                        $notice_id
                    ]);
                    $message = '投稿を更新しました。';
                } catch (PDOException $e) {
                    $error = '更新に失敗しました。';
                }
            }
            break;
            
        case 'delete_attachment':
            $attachment_id = $_POST['attachment_id'] ?? 0;
            try {
                $stmt = $pdo->prepare("SELECT file_path FROM notice_attachments WHERE id = ?");
                $stmt->execute([$attachment_id]);
                $attachment = $stmt->fetch();
                
                if ($attachment && file_exists($attachment['file_path'])) {
                    unlink($attachment['file_path']);
                }
                
                $stmt = $pdo->prepare("DELETE FROM notice_attachments WHERE id = ?");
                $stmt->execute([$attachment_id]);
                $message = '添付ファイルを削除しました。';
            } catch (PDOException $e) {
                $error = 'ファイル削除に失敗しました。';
            }
            break;
            
        case 'add_attachment':
            if (!empty($_FILES['new_attachment']['name'])) {
                $notice_id = $_POST['notice_id'] ?? 0;
                if (handleFileUpload($_FILES['new_attachment'], $notice_id)) {
                    $message = 'ファイルを追加しました。';
                } else {
                    $error = 'ファイルの追加に失敗しました。';
                }
            } else {
                $error = 'ファイルが選択されていません。';
            }
            break;
    }
}

// 投稿一覧取得
$stmt = $pdo->prepare("
    SELECT n.*, u.username,
           GROUP_CONCAT(
               CONCAT(na.id, ':', na.file_name, ':', na.file_path, ':', na.file_type) 
               SEPARATOR '|'
           ) as attachments
    FROM notices n 
    LEFT JOIN users u ON n.created_by = u.id 
    LEFT JOIN notice_attachments na ON n.id = na.notice_id
    GROUP BY n.id
    ORDER BY n.created_at DESC
");
$stmt->execute();
$notices = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理画面 - 院内ポータルサイト</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <!-- ヘッダー -->
        <header class="header">
            <h1><i class="fas fa-hospital"></i> 院内ポータルサイト</h1>
            <div class="header-actions">
                <span class="welcome">ようこそ、<?= htmlspecialchars(getCurrentUser()['username']) ?>さん</span>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-home"></i> ホーム
                </a>
                <a href="new_post.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> 新規投稿
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt"></i> ログアウト
                </a>
            </div>
        </header>

        <div class="admin-container">
            <div class="admin-header">
                <h2><i class="fas fa-cogs"></i> 管理画面</h2>
                <div>
                    <span style="color: #6c757d; font-size: 12px;">
                        投稿数: <?= count($notices) ?>件
                    </span>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="admin-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>タイトル</th>
                            <th>重要度</th>
                            <th>作成者</th>
                            <th>作成日</th>
                            <th>表示期間</th>
                            <th>状態</th>
                            <th>添付</th>
                            <th>アクション</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notices as $notice): ?>
                            <tr>
                                <td><?= $notice['id'] ?></td>
                                <td>
                                    <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= htmlspecialchars($notice['title']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="importance-badge" style="background-color: <?= getImportanceColor($notice['importance']) ?>">
                                        <?= getImportanceLabel($notice['importance']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($notice['username']) ?></td>
                                <td><?= date('Y/m/d', strtotime($notice['created_at'])) ?></td>
                                <td style="font-size: 11px;">
                                    <?= $notice['display_start'] ? date('Y/m/d', strtotime($notice['display_start'])) : '−' ?>
                                    〜
                                    <?= $notice['display_end'] ? date('Y/m/d', strtotime($notice['display_end'])) : '−' ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $notice['is_visible'] ? 'status-visible' : 'status-hidden' ?>">
                                        <?= $notice['is_visible'] ? '表示中' : '非表示' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($notice['attachments']): ?>
                                        <i class="fas fa-paperclip" title="<?= count(explode('|', $notice['attachments'])) ?>件"></i>
                                    <?php else: ?>
                                        <i class="fas fa-minus" style="color: #ccc;"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-primary" onclick="editNotice(<?= $notice['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('表示設定を変更しますか？')">
                                            <input type="hidden" name="action" value="toggle_visibility">
                                            <input type="hidden" name="notice_id" value="<?= $notice['id'] ?>">
                                            <button type="submit" class="btn <?= $notice['is_visible'] ? 'btn-secondary' : 'btn-primary' ?>">
                                                <i class="fas <?= $notice['is_visible'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('この投稿を削除しますか？')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="notice_id" value="<?= $notice['id'] ?>">
                                            <button type="submit" class="btn btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 編集モーダル -->
    <div id="editModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> 投稿編集</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" id="editForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="notice_id" id="edit_notice_id">
                
                <div id="editFormContent">
                    <!-- JavaScriptで動的に生成 -->
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">キャンセル</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> 更新
                    </button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .alert {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .attachment-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 5px 10px;
            background: #f8f9fa;
            margin: 5px 0;
            border-radius: 4px;
            font-size: 11px;
        }
        
        .attachment-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .attachment-delete {
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            padding: 2px;
        }
        
        .attachment-delete:hover {
            color: #a71e2a;
        }
        
        .file-upload-area {
            border: 2px dashed #ced4da;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        
        .file-upload-area:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }
        
        .file-upload-info i {
            font-size: 24px;
            color: #6c757d;
            margin-bottom: 10px;
        }
        
        .file-upload-info p {
            margin: 8px 0 4px 0;
            font-weight: 500;
            color: #495057;
        }
        
        .file-upload-info small {
            color: #6c757d;
            font-size: 11px;
        }
        
        .file-input {
            margin-top: 10px;
        }
        
        .file-preview {
            margin-top: 15px;
        }
        
        .selected-file {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e9ecef;
            padding: 8px 12px;
            border-radius: 15px;
            font-size: 12px;
            color: #495057;
        }
        
        .selected-file i {
            color: #6c757d;
        }
        
        .selected-file small {
            color: #6c757d;
            font-style: italic;
        }
        
        .clear-file {
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            padding: 2px;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 5px;
        }
        
        .clear-file:hover {
            background: #dc3545;
            color: white;
        }
        
        .attachment-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-start;
        }
    </style>

    <script>
        const notices = <?= json_encode($notices) ?>;
        
        function editNotice(noticeId) {
            const notice = notices.find(n => n.id == noticeId);
            if (!notice) return;
            
            document.getElementById('edit_notice_id').value = noticeId;
            
            let attachmentsHtml = '';
            if (notice.attachments) {
                const attachments = notice.attachments.split('|').filter(a => a);
                attachmentsHtml = `
                    <div class="form-group">
                        <label><i class="fas fa-paperclip"></i> 現在の添付ファイル</label>
                        <div>
                `;
                
                attachments.forEach(attachment => {
                    const [id, fileName, filePath, fileType] = attachment.split(':');
                    let icon = 'fas fa-file';
                    if (fileType.includes('image')) icon = 'fas fa-file-image';
                    else if (fileType.includes('pdf')) icon = 'fas fa-file-pdf';
                    else if (fileType.includes('word')) icon = 'fas fa-file-word';
                    else if (fileType.includes('excel')) icon = 'fas fa-file-excel';
                    
                    attachmentsHtml += `
                        <div class="attachment-item">
                            <div class="attachment-info">
                                <i class="${icon}"></i>
                                <span>${fileName}</span>
                            </div>
                            <button type="button" class="attachment-delete" onclick="deleteAttachment(${id}, ${noticeId})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                });
                
                attachmentsHtml += `
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-plus"></i> ファイル追加</label>
                        <input type="file" name="new_attachment" class="form-control" 
                               accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt">
                        <input type="hidden" name="add_attachment_to" value="${noticeId}">
                    </div>
                `;
            }
            
            document.getElementById('editFormContent').innerHTML = `
                <div class="form-group">
                    <label for="edit_title">タイトル</label>
                    <input type="text" id="edit_title" name="title" class="form-control" 
                           value="${escapeHtml(notice.title)}" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_content">内容</label>
                    <textarea id="edit_content" name="content" class="form-control" rows="6" required>${escapeHtml(notice.content)}</textarea>
                </div>
                
                <div class="form-group">
                    <label>重要度</label>
                    <div class="importance-options">
                        <div class="importance-option important">
                            <input type="radio" id="edit_important" name="importance" value="important" ${notice.importance === 'important' ? 'checked' : ''}>
                            <label for="edit_important">重要</label>
                        </div>
                        <div class="importance-option notice">
                            <input type="radio" id="edit_notice" name="importance" value="notice" ${notice.importance === 'notice' ? 'checked' : ''}>
                            <label for="edit_notice">周知</label>
                        </div>
                        <div class="importance-option contact">
                            <input type="radio" id="edit_contact" name="importance" value="contact" ${notice.importance === 'contact' ? 'checked' : ''}>
                            <label for="edit_contact">連絡</label>
                        </div>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="edit_display_start">表示開始日</label>
                        <input type="date" id="edit_display_start" name="display_start" class="form-control" 
                               value="${notice.display_start || ''}">
                    </div>
                    <div class="form-group">
                        <label for="edit_display_end">表示終了日</label>
                        <input type="date" id="edit_display_end" name="display_end" class="form-control" 
                               value="${notice.display_end || ''}">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_visible" ${notice.is_visible ? 'checked' : ''}> 
                        表示する
                    </label>
                </div>
                
                ${fileManagementHtml}
            `;
            
            document.getElementById('editModal').classList.add('show');
        }
        
        function deleteAttachment(attachmentId, noticeId) {
            if (confirm('このファイルを削除しますか？')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_attachment">
                    <input type="hidden" name="attachment_id" value="${attachmentId}">
                    <input type="hidden" name="notice_id" value="${noticeId}">
                `;
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // ファイル関連の新機能
        function handleFileSelection(input, noticeId) {
            const preview = document.getElementById(`file_preview_${noticeId}`);
            const uploadBtn = document.getElementById(`upload_btn_${noticeId}`);
            const clearBtn = document.getElementById(`clear_btn_${noticeId}`);
            
            if (input.files && input.files.length > 0) {
                const file = input.files[0];
                
                // ファイルサイズチェック（10MB制限）
                if (file.size > 10 * 1024 * 1024) {
                    showAlert('ファイルサイズが大きすぎます。10MB以下のファイルを選択してください。', 'error');
                    clearFileSelection(noticeId);
                    return;
                }
                
                // プレビュー表示
                let icon = 'fas fa-file';
                let colorClass = '';
                
                if (file.type.startsWith('image/')) {
                    icon = 'fas fa-file-image';
                    colorClass = 'file-image';
                } else if (file.type === 'application/pdf') {
                    icon = 'fas fa-file-pdf';
                    colorClass = 'file-pdf';
                } else if (file.type.includes('word')) {
                    icon = 'fas fa-file-word';
                    colorClass = 'file-word';
                } else if (file.type.includes('excel') || file.type.includes('sheet')) {
                    icon = 'fas fa-file-excel';
                    colorClass = 'file-excel';
                }
                
                preview.innerHTML = `
                    <div class="selected-file-preview ${colorClass}">
                        <div class="file-info">
                            <i class="${icon}"></i>
                            <div class="file-details">
                                <span class="file-name">${file.name}</span>
                                <small class="file-size">${formatFileSize(file.size)}</small>
                            </div>
                        </div>
                        <div class="file-status">
                            <i class="fas fa-clock text-warning"></i>
                            <span>アップロード待ち</span>
                        </div>
                    </div>
                `;
                
                uploadBtn.disabled = false;
                clearBtn.style.display = 'inline-block';
            } else {
                clearFileSelection(noticeId);
            }
        }
        
        function clearFileSelection(noticeId) {
            const input = document.getElementById(`file_input_${noticeId}`);
            const preview = document.getElementById(`file_preview_${noticeId}`);
            const uploadBtn = document.getElementById(`upload_btn_${noticeId}`);
            const clearBtn = document.getElementById(`clear_btn_${noticeId}`);
            
            if (input) input.value = '';
            if (preview) preview.innerHTML = '';
            if (uploadBtn) uploadBtn.disabled = true;
            if (clearBtn) clearBtn.style.display = 'none';
        }
        
        function uploadNewFile(noticeId) {
            const fileInput = document.getElementById(`file_input_${noticeId}`);
            const uploadBtn = document.getElementById(`upload_btn_${noticeId}`);
            
            if (!fileInput.files || fileInput.files.length === 0) {
                showAlert('ファイルを選択してください。', 'error');
                return;
            }
            
            // アップロード中の表示
            uploadBtn.disabled = true;
            uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> アップロード中...';
            
            const formData = new FormData();
            formData.append('action', 'add_attachment');
            formData.append('notice_id', noticeId);
            formData.append('new_attachment', fileInput.files[0]);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                // アップロード成功の場合、ページをリロード
                if (data.includes('ファイルを追加しました')) {
                    showAlert('ファイルを追加しました。', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('アップロードに失敗しました。', 'error');
                    uploadBtn.disabled = false;
                    uploadBtn.innerHTML = '<i class="fas fa-upload"></i> ファイルをアップロード';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('通信エラーが発生しました。', 'error');
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = '<i class="fas fa-upload"></i> ファイルをアップロード';
            });
        }
        
        function confirmDeleteAttachment(attachmentId, noticeId, fileName) {
            if (confirm(`ファイル "${fileName}" を削除しますか？\nこの操作は取り消せません。`)) {
                deleteAttachmentById(attachmentId, noticeId, fileName);
            }
        }
        
        function deleteAttachmentById(attachmentId, noticeId, fileName) {
            const attachmentElement = document.getElementById(`attachment_${attachmentId}`);
            if (attachmentElement) {
                attachmentElement.style.opacity = '0.5';
            }
            
            const formData = new FormData();
            formData.append('action', 'delete_attachment');
            formData.append('attachment_id', attachmentId);
            formData.append('notice_id', noticeId);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                if (data.includes('添付ファイルを削除しました')) {
                    showAlert(`ファイル "${fileName}" を削除しました。`, 'success');
                    if (attachmentElement) {
                        attachmentElement.remove();
                    }
                } else {
                    showAlert('ファイル削除に失敗しました。', 'error');
                    if (attachmentElement) {
                        attachmentElement.style.opacity = '1';
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('通信エラーが発生しました。', 'error');
                if (attachmentElement) {
                    attachmentElement.style.opacity = '1';
                }
            });
        }
        
        function openFile(filePath) {
            window.open(filePath, '_blank');
        }
        
        function downloadFile(filePath, fileName) {
            const link = document.createElement('a');
            link.href = filePath;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        function showAlert(message, type = 'info') {
            // 既存のアラートを削除
            const existingAlert = document.querySelector('.temp-alert');
            if (existingAlert) {
                existingAlert.remove();
            }
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} temp-alert`;
            alertDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                animation: slideIn 0.3s ease;
            `;
            
            const icon = type === 'success' ? 'fa-check-circle' : 
                        type === 'error' ? 'fa-exclamation-triangle' : 'fa-info-circle';
            
            alertDiv.innerHTML = `
                <i class="fas ${icon}"></i>
                ${message}
                <button onclick="this.parentElement.remove()" style="background: none; border: none; float: right; cursor: pointer;">×</button>
            `;
            
            document.body.appendChild(alertDiv);
            
            // 3秒後に自動削除
            setTimeout(() => {
                if (alertDiv.parentElement) {
                    alertDiv.remove();
                }
            }, 3000);
        }
        
        // ファイルサイズをフォーマット
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // モーダル制御
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('editModal');
            const closeModalBtns = document.querySelectorAll('.close-modal');
            
            closeModalBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    modal.classList.remove('show');
                });
            });
            
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>