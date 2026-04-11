<script>
  let tasks = [
    { id: 1, text: 'Изучить Svelte', completed: true },
    { id: 2, text: 'Создать приложение', completed: false },
    { id: 3, text: 'Разобраться с реактивностью', completed: false }
  ];
  
  let newTask = '';
  
  function addTask() {
    if (newTask.trim() === '') return;
    
    tasks = [...tasks, {
      id: Date.now(),
      text: newTask,
      completed: false
    }];
    
    newTask = '';
  }
  
  function deleteTask(id) {
    tasks = tasks.filter(task => task.id !== id);
  }
  
  function toggleTask(id) {
    tasks = tasks.map(task => 
      task.id === id ? { ...task, completed: !task.completed } : task
    );
  }
  
  // Вычисляемое свойство
  $: remainingTasks = tasks.filter(t => !t.completed).length;
</script>

<main>
  <h1>Мой Todo List</h1>
  
  <!-- Форма добавления -->
  <div class="add-form">
    <input 
      type="text" 
      bind:value={newTask}
      placeholder="Новая задача..."
      on:keydown={(e) => e.key === 'Enter' && addTask()}
    />
    <button on:click={addTask}>Добавить</button>
  </div>
  
  <!-- Статистика -->
  <div class="stats">
    <p>Всего задач: {tasks.length}</p>
    <p>Осталось выполнить: {remainingTasks}</p>
  </div>
  
  <!-- Список задач -->
  <ul class="task-list">
    {#each tasks as task (task.id)}
      <li class:completed={task.completed}>
        <input 
          type="checkbox" 
          checked={task.completed}
          on:change={() => toggleTask(task.id)}
        />
        <span>{task.text}</span>
        <button on:click={() => deleteTask(task.id)}>×</button>
      </li>
    {:else}
      <li class="empty">Нет задач. Добавьте первую!</li>
    {/each}
  </ul>
</main>

<style>
  main {
    max-width: 400px;
    margin: 2rem auto;
    padding: 1rem;
    font-family: sans-serif;
  }
  
  .add-form {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1rem;
  }
  
  input[type="text"] {
    flex: 1;
    padding: 0.5rem;
    border: 1px solid #ccc;
    border-radius: 4px;
  }
  
  button {
    padding: 0.5rem 1rem;
    background: #4CAF50;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
  }
  
  button:hover {
    background: #45a049;
  }
  
  .stats {
    background: #f5f5f5;
    padding: 0.5rem;
    border-radius: 4px;
    margin-bottom: 1rem;
  }
  
  .task-list {
    list-style: none;
    padding: 0;
  }
  
  .task-list li {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem;
    border-bottom: 1px solid #eee;
  }
  
  .task-list li.completed span {
    text-decoration: line-through;
    color: #888;
  }
  
  .task-list button {
    margin-left: auto;
    background: #f44336;
    padding: 0.2rem 0.5rem;
  }
  
  .empty {
    color: #666;
    font-style: italic;
    text-align: center;
  }
</style>