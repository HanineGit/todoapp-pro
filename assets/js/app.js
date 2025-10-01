// Configuration de l'API
const API_BASE = './api';

// État global de l'application
let currentTasks = [];
let currentCategories = [];
let currentFilters = {
    status: '',
    priority: '',
    category_id: ''
};
let currentView = 'list';

// Initialisation de l'application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    setupEventListeners();
});

// Initialisation
async function initializeApp() {
    showLoading(true);
    try {
        await Promise.all([
            loadCategories(),
            loadTasks(),
            loadStats()
        ]);
    } catch (error) {
        showToast('Erreur lors du chargement des données', 'error');
        console.error('Erreur d\'initialisation:', error);
    } finally {
        showLoading(false);
    }
}

// Configuration des écouteurs d'événements
function setupEventListeners() {
    // Boutons principaux
    document.getElementById('addTaskBtn').addEventListener('click', () => openTaskModal());
    document.getElementById('addCategoryBtn').addEventListener('click', () => openCategoryModal());
    
    // Formulaires
    document.getElementById('taskForm').addEventListener('submit', handleTaskSubmit);
    document.getElementById('categoryForm').addEventListener('submit', handleCategorySubmit);
    
    // Filtres
    document.getElementById('statusFilter').addEventListener('change', handleFilterChange);
    document.getElementById('priorityFilter').addEventListener('change', handleFilterChange);
    document.getElementById('categoryFilter').addEventListener('change', handleFilterChange);
    
    // Vues
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const view = e.target.closest('.view-btn').dataset.view;
            switchView(view);
        });
    });
    
    // Couleurs prédéfinies
    document.querySelectorAll('.color-preset').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const color = e.target.dataset.color;
            document.getElementById('categoryColor').value = color;
        });
    });
    
    // Fermeture des modales en cliquant à l'extérieur
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeAllModals();
            }
        });
    });
}

// Gestion des tâches
async function loadTasks() {
    try {
        const params = new URLSearchParams();
        if (currentFilters.status) params.append('status', currentFilters.status);
        if (currentFilters.priority) params.append('priority', currentFilters.priority);
        if (currentFilters.category_id) params.append('category_id', currentFilters.category_id);
        
        const response = await fetch(`${API_BASE}/tasks.php?${params}`);
        if (!response.ok) throw new Error('Erreur lors du chargement des tâches');
        
        currentTasks = await response.json();
        renderTasks();
        await loadStats(); // Recharger les stats après le chargement des tâches
    } catch (error) {
        showToast('Erreur lors du chargement des tâches', 'error');
        console.error('Erreur loadTasks:', error);
    }
}

function renderTasks() {
    const container = document.getElementById('tasksContainer');
    const emptyState = document.getElementById('emptyState');
    
    if (currentTasks.length === 0) {
        container.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }
    
    container.style.display = 'flex';
    emptyState.style.display = 'none';
    
    container.innerHTML = currentTasks.map(task => createTaskCard(task)).join('');
    
    // Ajouter les écouteurs d'événements pour les actions des tâches
    container.querySelectorAll('.task-card').forEach(card => {
        const taskId = card.dataset.taskId;
        
        card.querySelector('.btn-edit')?.addEventListener('click', () => editTask(taskId));
        card.querySelector('.btn-delete')?.addEventListener('click', () => deleteTask(taskId));
        card.querySelector('.btn-toggle')?.addEventListener('click', () => toggleTaskStatus(taskId));
    });
}

function createTaskCard(task) {
    const dueDate = task.due_date ? new Date(task.due_date) : null;
    const isOverdue = dueDate && dueDate < new Date() && task.status !== 'completed';
    
    return `
        <div class="task-card ${task.status}" data-task-id="${task.id}">
            <div class="task-header">
                <div>
                    <h3 class="task-title">${escapeHtml(task.title)}</h3>
                    ${task.description ? `<p class="task-description">${escapeHtml(task.description)}</p>` : ''}
                </div>
                <div class="task-actions">
                    <button class="btn-icon btn-edit" title="Modifier">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon btn-toggle" title="${task.status === 'completed' ? 'Marquer comme non terminée' : 'Marquer comme terminée'}">
                        <i class="fas fa-${task.status === 'completed' ? 'undo' : 'check'}"></i>
                    </button>
                    <button class="btn-icon btn-delete" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            <div class="task-meta">
                <span class="task-priority ${task.priority}">${getPriorityLabel(task.priority)}</span>
                <span class="task-status ${task.status}">${getStatusLabel(task.status)}</span>
                ${task.category_name ? `
                    <div class="task-category">
                        <div class="category-color" style="background-color: ${task.category_color}"></div>
                        ${escapeHtml(task.category_name)}
                    </div>
                ` : ''}
                ${task.due_date ? `
                    <span class="task-due-date ${isOverdue ? 'overdue' : ''}">
                        <i class="fas fa-calendar"></i>
                        ${formatDate(task.due_date)}
                    </span>
                ` : ''}
            </div>
        </div>
    `;
}

async function createTask(taskData) {
    try {
        const response = await fetch(`${API_BASE}/tasks.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(taskData)
        });
        
        if (!response.ok) throw new Error('Erreur lors de la création de la tâche');
        
        showToast('Tâche créée avec succès', 'success');
        await loadTasks();
        closeTaskModal();
    } catch (error) {
        showToast('Erreur lors de la création de la tâche', 'error');
        console.error('Erreur createTask:', error);
    }
}

async function updateTask(taskData) {
    try {
        const response = await fetch(`${API_BASE}/tasks.php`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(taskData)
        });
        
        if (!response.ok) throw new Error('Erreur lors de la mise à jour de la tâche');
        
        showToast('Tâche mise à jour avec succès', 'success');
        await loadTasks();
        closeTaskModal();
    } catch (error) {
        showToast('Erreur lors de la mise à jour de la tâche', 'error');
        console.error('Erreur updateTask:', error);
    }
}

async function deleteTask(taskId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette tâche ?')) return;
    
    try {
        const response = await fetch(`${API_BASE}/tasks.php`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: parseInt(taskId) })
        });
        
        if (!response.ok) throw new Error('Erreur lors de la suppression de la tâche');
        
        showToast('Tâche supprimée avec succès', 'success');
        await loadTasks();
    } catch (error) {
        showToast('Erreur lors de la suppression de la tâche', 'error');
        console.error('Erreur deleteTask:', error);
    }
}

async function toggleTaskStatus(taskId) {
    const task = currentTasks.find(t => t.id == taskId);
    if (!task) return;
    
    const newStatus = task.status === 'completed' ? 'pending' : 'completed';
    
    try {
        const response = await fetch(`${API_BASE}/tasks.php`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: parseInt(taskId),
                title: task.title,
                description: task.description,
                category_id: task.category_id,
                priority: task.priority,
                status: newStatus,
                due_date: task.due_date
            })
        });
        
        if (!response.ok) throw new Error('Erreur lors de la mise à jour du statut');
        
        showToast(`Tâche marquée comme ${newStatus === 'completed' ? 'terminée' : 'non terminée'}`, 'success');
        await loadTasks();
    } catch (error) {
        showToast('Erreur lors de la mise à jour du statut', 'error');
        console.error('Erreur toggleTaskStatus:', error);
    }
}

// Gestion des catégories
async function loadCategories() {
    try {
        const response = await fetch(`${API_BASE}/categories.php`);
        if (!response.ok) throw new Error('Erreur lors du chargement des catégories');
        
        currentCategories = await response.json();
        renderCategories();
        updateCategorySelects();
    } catch (error) {
        showToast('Erreur lors du chargement des catégories', 'error');
        console.error('Erreur loadCategories:', error);
    }
}

function renderCategories() {
    const container = document.getElementById('categoriesList');
    
    if (currentCategories.length === 0) {
        container.innerHTML = '<p class="text-muted">Aucune catégorie</p>';
        return;
    }
    
    container.innerHTML = currentCategories.map(category => `
        <div class="category-item" data-category-id="${category.id}">
            <div class="category-info">
                <div class="category-color" style="background-color: ${category.color}"></div>
                <span class="category-name">${escapeHtml(category.name)}</span>
            </div>
            <span class="category-count">${category.task_count}</span>
        </div>
    `).join('');
}

function updateCategorySelects() {
    const selects = [
        document.getElementById('taskCategory'),
        document.getElementById('categoryFilter')
    ];
    
    selects.forEach(select => {
        const currentValue = select.value;
        const isFilter = select.id === 'categoryFilter';
        
        // Garder la première option (Aucune/Toutes)
        const firstOption = select.querySelector('option');
        select.innerHTML = '';
        select.appendChild(firstOption);
        
        currentCategories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            select.appendChild(option);
        });
        
        select.value = currentValue;
    });
}

async function createCategory(categoryData) {
    try {
        const response = await fetch(`${API_BASE}/categories.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(categoryData)
        });
        
        if (!response.ok) throw new Error('Erreur lors de la création de la catégorie');
        
        showToast('Catégorie créée avec succès', 'success');
        await loadCategories();
        closeCategoryModal();
    } catch (error) {
        showToast('Erreur lors de la création de la catégorie', 'error');
        console.error('Erreur createCategory:', error);
    }
}

// Gestion des statistiques
async function loadStats() {
    try {
        const response = await fetch(`${API_BASE}/stats.php`);
        if (!response.ok) throw new Error('Erreur lors du chargement des statistiques');
        
        const stats = await response.json();
        updateStatsDisplay(stats);
    } catch (error) {
        showToast('Erreur lors du chargement des statistiques', 'error');
        console.error('Erreur loadStats:', error);
    }
}

function updateStatsDisplay(stats) {
    document.getElementById('totalTasks').textContent = stats.total || 0;
    document.getElementById('completedTasks').textContent = stats.completed || 0;
    document.getElementById('pendingTasks').textContent = stats.pending || 0;
    document.getElementById('overdueTasks').textContent = stats.overdue || 0;
}

// Gestion des modales
function openTaskModal(taskId = null) {
    const modal = document.getElementById('taskModal');
    const form = document.getElementById('taskForm');
    const title = document.getElementById('modalTitle');
    
    form.reset();
    
    if (taskId) {
        const task = currentTasks.find(t => t.id == taskId);
        if (task) {
            title.textContent = 'Modifier la Tâche';
            document.getElementById('taskId').value = task.id;
            document.getElementById('taskTitle').value = task.title;
            document.getElementById('taskDescription').value = task.description || '';
            document.getElementById('taskCategory').value = task.category_id || '';
            document.getElementById('taskPriority').value = task.priority;
            document.getElementById('taskStatus').value = task.status;
            document.getElementById('taskDueDate').value = task.due_date || '';
        }
    } else {
        title.textContent = 'Nouvelle Tâche';
        document.getElementById('taskId').value = '';
    }
    
    modal.classList.add('active');
}

function closeTaskModal() {
    document.getElementById('taskModal').classList.remove('active');
}

function openCategoryModal() {
    const modal = document.getElementById('categoryModal');
    document.getElementById('categoryForm').reset();
    modal.classList.add('active');
}

function closeCategoryModal() {
    document.getElementById('categoryModal').classList.remove('active');
}

function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.classList.remove('active');
    });
}

// Gestion des formulaires
async function handleTaskSubmit(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const taskData = {
        title: formData.get('taskTitle') || document.getElementById('taskTitle').value,
        description: document.getElementById('taskDescription').value,
        category_id: document.getElementById('taskCategory').value || null,
        priority: document.getElementById('taskPriority').value,
        status: document.getElementById('taskStatus').value,
        due_date: document.getElementById('taskDueDate').value || null
    };
    
    const taskId = document.getElementById('taskId').value;
    
    if (taskId) {
        taskData.id = parseInt(taskId);
        await updateTask(taskData);
    } else {
        await createTask(taskData);
    }
}

async function handleCategorySubmit(e) {
    e.preventDefault();
    
    const categoryData = {
        name: document.getElementById('categoryName').value,
        color: document.getElementById('categoryColor').value
    };
    
    await createCategory(categoryData);
}

// Gestion des filtres
function handleFilterChange() {
    currentFilters.status = document.getElementById('statusFilter').value;
    currentFilters.priority = document.getElementById('priorityFilter').value;
    currentFilters.category_id = document.getElementById('categoryFilter').value;
    
    loadTasks();
}

// Gestion des vues
function switchView(view) {
    currentView = view;
    
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.view === view);
    });
    
    const container = document.getElementById('tasksContainer');
    container.classList.toggle('grid-view', view === 'grid');
}

// Fonctions utilitaires
function editTask(taskId) {
    openTaskModal(taskId);
}

function showLoading(show) {
    const loading = document.getElementById('loading');
    loading.style.display = show ? 'block' : 'none';
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    const icon = type === 'success' ? 'check-circle' : 
                 type === 'error' ? 'exclamation-circle' : 
                 'exclamation-triangle';
    
    toast.innerHTML = `
        <i class="fas fa-${icon}"></i>
        <span>${message}</span>
    `;
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 5000);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        day: 'numeric',
        month: 'short',
        year: 'numeric'
    });
}

function getPriorityLabel(priority) {
    const labels = {
        'high': 'Haute',
        'medium': 'Moyenne',
        'low': 'Basse'
    };
    return labels[priority] || priority;
}

function getStatusLabel(status) {
    const labels = {
        'pending': 'En attente',
        'in_progress': 'En cours',
        'completed': 'Terminée'
    };
    return labels[status] || status;
}

// Gestion des raccourcis clavier
document.addEventListener('keydown', function(e) {
    // Échap pour fermer les modales
    if (e.key === 'Escape') {
        closeAllModals();
    }
    
    // Ctrl+N pour nouvelle tâche
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        openTaskModal();
    }
});
