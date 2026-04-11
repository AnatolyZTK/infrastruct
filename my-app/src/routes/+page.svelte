<script lang="ts">
	import { onDestroy, onMount } from 'svelte';
	import {
		ApiError,
		login,
		getContacts,
		sendMessage as postMessage,
		fetchMessages,
		type AuthUser,
		type Contact,
		type ChatMessage
	} from '$lib/api';

	const isUnauthorized = (e: unknown) => e instanceof ApiError && e.status === 401;
	import { clearDraft, readDraft, saveDraft } from '$lib/storage';

	let email = '';
	let password = '';
	let user: AuthUser | null = null;
	let contacts: Contact[] = [];
	let selected: Contact | null = null;
	let messages: ChatMessage[] = [];
	let draft = '';
	let status = '';
	let error = '';
	let pollTimer: ReturnType<typeof setInterval> | null = null;

	const AUTH_KEY = 'auth';

	const saveSession = (token: string, u: AuthUser) => {
		localStorage.setItem(AUTH_KEY, JSON.stringify({ token, user: u }));
		user = u;
	};

	const logout = () => {
		localStorage.removeItem(AUTH_KEY);
		user = null;
		selected = null;
		messages = [];
		stopPoll();
	};

	const stopPoll = () => {
		if (pollTimer) {
			clearInterval(pollTimer);
			pollTimer = null;
		}
	};

	const startPoll = () => {
		stopPoll();
		pollTimer = setInterval(syncThread, 2500);
	};

	const handleLogin = async () => {
		error = '';
		status = 'Вход…';
		try {
			const { token, user: u } = await login(email.trim(), password);
			saveSession(token, u);
			password = '';
			status = 'Онлайн';
			await refreshContacts();
			startPoll();
		} catch (e) {
			status = '';
			error =
				e instanceof ApiError
					? e.status === 401
						? 'Неверный email или пароль'
						: e.message
					: 'Ошибка входа';
		}
	};

	const refreshContacts = async () => {
		try {
			contacts = await getContacts();
			if (!selected && contacts.length) {
				await selectContact(contacts[0]);
			}
		} catch (e) {
			if (isUnauthorized(e)) {
				logout();
				return;
			}
			status = 'контакты недоступны';
		}
	};

	const maxCreatedAt = () =>
		messages.reduce((m, x) => Math.max(m, x.created_at ?? 0), 0);

	const syncThread = async () => {
		if (!user || !selected) return;
		try {
			const since = maxCreatedAt();
			const fresh = await fetchMessages(selected.id, since);
			if (!fresh.length) return;
			const byKey = new Map<string | number, ChatMessage>();
			for (const m of messages) {
				const k = m.id ?? m.localId ?? `${m.sender_id}-${m.created_at}`;
				byKey.set(k, m);
			}
			for (const m of fresh) {
				byKey.set(m.id ?? `${m.sender_id}-${m.created_at}`, m);
			}
			messages = [...byKey.values()].sort(
				(a, b) => (a.created_at ?? 0) - (b.created_at ?? 0)
			);
		} catch (e) {
			if (isUnauthorized(e)) {
				logout();
				return;
			}
			status = 'сеть';
		}
	};

	const selectContact = async (contact: Contact) => {
		selected = contact;
		draft = readDraft(String(contact.id));
		messages = [];
		error = '';
		try {
			messages = await fetchMessages(contact.id, 0);
		} catch (e) {
			if (isUnauthorized(e)) {
				logout();
				return;
			}
			error = 'Не удалось загрузить переписку';
		}
	};

	const send = async () => {
		if (!user || !selected || !draft.trim()) return;
		const text = draft.trim().slice(0, 2000);
		const localId = `local-${Date.now()}`;
		const optimistic: ChatMessage = {
			localId,
			sender_id: user.id,
			receiver_id: selected.id,
			content: text,
			created_at: Math.floor(Date.now() / 1000),
			delivered: false
		};
		messages = [...messages, optimistic];
		draft = '';
		clearDraft(String(selected.id));
		try {
			const saved = await postMessage({ receiver_id: selected.id, content: text });
			messages = messages.map((m) =>
				m.localId === localId ? { ...saved, delivered: true } : m
			);
		} catch (e) {
			if (isUnauthorized(e)) {
				messages = messages.filter((m) => m.localId !== localId);
				logout();
				return;
			}
			messages = messages.filter((m) => m.localId !== localId);
			draft = text;
			error = 'Не отправилось';
		}
	};

	const tryRestore = async () => {
		const raw = localStorage.getItem(AUTH_KEY);
		if (!raw) return;
		try {
			const { user: u } = JSON.parse(raw) as { user: AuthUser };
			user = u;
			email = u.email;
			status = 'Онлайн';
			await refreshContacts();
			startPoll();
		} catch {
			logout();
		}
	};

	onMount(() => {
		tryRestore();
	});

	onDestroy(() => stopPoll());
</script>

<section class="shell">
	<aside class="contacts">
		<header>
			<h1>Чат</h1>
			{#if user}
				<button type="button" class="link" on:click={logout}>Выйти</button>
			{/if}
		</header>

		{#if !user}
			<div class="login">
				{#if error}
					<p class="err">{error}</p>
				{/if}
				<label>
					<span>Email</span>
					<input type="email" autocomplete="username" bind:value={email} placeholder="alice@chat.local" />
				</label>
				<label>
					<span>Пароль</span>
					<input type="password" autocomplete="current-password" bind:value={password} />
				</label>
				<button type="button" on:click={handleLogin}>Войти</button>
				<p class="hint">Демо: alice@chat.local / <code>demo</code></p>
			</div>
		{:else}
			<p class="me">{user.displayName}</p>
			<p class="sub">{user.email}</p>
			{#if status}
				<p class="status">{status}</p>
			{/if}
			<div class="contact-list">
				{#each contacts as contact (contact.id)}
					<button
						type="button"
						class="contact"
						class:selected={selected?.id === contact.id}
						on:click={() => selectContact(contact)}
					>
						<span class="dot gray"></span>
						<span>{contact.username}</span>
					</button>
				{/each}
			</div>
		{/if}
	</aside>

	<section class="chat">
		{#if !user}
			<p class="empty">Войдите, чтобы видеть контакты</p>
		{:else if !selected}
			<p class="empty">Выберите контакт</p>
		{:else}
			<header class="chat-head">
				<div>
					<h3>{selected.username}</h3>
					{#if error}
						<small class="err">{error}</small>
					{/if}
				</div>
			</header>

			<div class="messages">
				{#each messages as msg (msg.id ?? msg.localId)}
					<div class="bubble" class:mine={msg.sender_id === user.id}>
						<div class="text">{msg.content}</div>
						<small>
							{msg.created_at ? new Date(msg.created_at * 1000).toLocaleTimeString() : ''}
							{#if msg.sender_id === user.id}
								{msg.delivered ? ' ✓' : ' …'}
							{/if}
						</small>
					</div>
				{/each}
			</div>

			<div class="composer">
				<textarea
					bind:value={draft}
					placeholder="Сообщение…"
					maxlength="2000"
					rows="3"
					on:input={() => selected && saveDraft(String(selected.id), draft)}
					on:keydown={(e) => {
						if (e.key === 'Enter' && !e.shiftKey) {
							e.preventDefault();
							send();
						}
					}}
				></textarea>
				<div class="actions">
					<span>{draft.length}/2000</span>
					<button type="button" on:click={send} disabled={!draft.trim()}>Отправить</button>
				</div>
			</div>
		{/if}
	</section>
</section>

<style>
	.shell {
		display: grid;
		grid-template-columns: 280px 1fr;
		min-height: 100vh;
	}
	.contacts {
		background: linear-gradient(180deg, #153025, #0f1f1a);
		border-right: 1px solid #0a1612;
		padding: 16px;
	}
	header {
		display: flex;
		justify-content: space-between;
		align-items: center;
		gap: 8px;
		color: #b9f3c1;
	}
	.contacts h1 {
		margin: 0;
		font-size: 1.25rem;
	}
	button.link {
		background: transparent;
		border: none;
		color: #7ecf9a;
		cursor: pointer;
		font-size: 0.85rem;
		text-decoration: underline;
		padding: 4px;
	}
	.me {
		margin: 12px 0 0;
		font-weight: 600;
		color: #e6fff1;
	}
	.sub {
		margin: 4px 0 0;
		font-size: 0.8rem;
		color: #7fa78e;
	}
	.status {
		font-size: 0.75rem;
		color: #7ecf9a;
		margin: 8px 0 0;
	}
	.login {
		display: grid;
		gap: 10px;
		margin-top: 16px;
	}
	label {
		display: grid;
		gap: 4px;
		font-size: 0.8rem;
		color: #9db8ac;
	}
	input,
	textarea {
		background: #0f1f1a;
		border: 1px solid #1f3d31;
		color: #e6fff1;
		padding: 10px 12px;
		border-radius: 8px;
		font-size: 0.95rem;
		width: 100%;
		box-sizing: border-box;
	}
	button[type='button']:not(.link) {
		background: #1f8f4f;
		border: none;
		color: #f1fff7;
		padding: 10px 14px;
		border-radius: 8px;
		cursor: pointer;
		font-weight: 600;
	}
	button:disabled {
		opacity: 0.45;
		cursor: not-allowed;
	}
	.hint {
		font-size: 0.75rem;
		color: #6e8b7d;
		margin: 0;
	}
	.hint code {
		background: #0f1f1a;
		padding: 2px 6px;
		border-radius: 4px;
	}
	.err {
		color: #f5a097;
		font-size: 0.85rem;
		margin: 0;
	}
	.contact-list {
		margin-top: 16px;
		display: flex;
		flex-direction: column;
		gap: 6px;
	}
	.contact {
		display: flex;
		gap: 10px;
		align-items: center;
		padding: 10px 12px;
		border-radius: 8px;
		cursor: pointer;
		color: #dfe9e4;
		border: 1px solid transparent;
		background: transparent;
		text-align: left;
		font: inherit;
		width: 100%;
		box-sizing: border-box;
	}
	.contact:hover,
	.contact.selected {
		background: #173828;
		border-color: #1f8f4f;
	}
	.dot {
		width: 10px;
		height: 10px;
		border-radius: 50%;
		flex-shrink: 0;
	}
	.gray {
		background: #6b6b6b;
	}
	.chat {
		display: flex;
		flex-direction: column;
		background: #0a1612;
		min-height: 100vh;
	}
	.chat-head {
		padding: 14px 18px;
		background: #0d1b16;
		border-bottom: 1px solid #0f241b;
	}
	.chat-head h3 {
		margin: 0;
		color: #e6fff1;
	}
	.messages {
		flex: 1;
		padding: 16px;
		display: flex;
		flex-direction: column;
		gap: 10px;
		overflow-y: auto;
	}
	.bubble {
		max-width: min(420px, 85vw);
		padding: 10px 12px;
		border-radius: 12px;
		background: #10241a;
		border: 1px solid #1f3d31;
		align-self: flex-start;
	}
	.bubble.mine {
		align-self: flex-end;
		background: #153825;
		border-color: #1f8f4f;
	}
	.bubble .text {
		white-space: pre-wrap;
		word-break: break-word;
	}
	.bubble small {
		display: block;
		color: #7fa78e;
		margin-top: 6px;
		font-size: 0.7rem;
	}
	.composer {
		border-top: 1px solid #10241a;
		padding: 12px 16px 16px;
		display: grid;
		gap: 8px;
	}
	.actions {
		display: flex;
		justify-content: space-between;
		align-items: center;
		font-size: 0.8rem;
		color: #9db8ac;
	}
	.empty {
		padding: 48px 24px;
		color: #73877b;
		text-align: center;
	}
	@media (max-width: 760px) {
		.shell {
			grid-template-columns: 1fr;
		}
		.contacts {
			border-right: none;
			border-bottom: 1px solid #0a1612;
		}
	}
</style>
