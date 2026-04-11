const DB_NAME = 'lightchat';
const STORE_MESSAGES = 'messages';
const STORE_META = 'meta';
const VERSION = 1;

type StoredMessage = {
	id?: number;
	localId?: string;
	content: string;
	sender_id: number;
	receiver_id: number;
	created_at?: number;
	delivered?: boolean;
};

function openDb(): Promise<IDBDatabase> {
	return new Promise((resolve, reject) => {
		const req = indexedDB.open(DB_NAME, VERSION);
		req.onerror = () => reject(req.error);
		req.onupgradeneeded = () => {
			const db = req.result;
			if (!db.objectStoreNames.contains(STORE_MESSAGES)) {
				db.createObjectStore(STORE_MESSAGES, { keyPath: 'localId' });
			}
			if (!db.objectStoreNames.contains(STORE_META)) {
				db.createObjectStore(STORE_META, { keyPath: 'key' });
			}
		};
		req.onsuccess = () => resolve(req.result);
	});
}

export async function saveMessages(messages: StoredMessage[]) {
	const db = await openDb();
	const tx = db.transaction(STORE_MESSAGES, 'readwrite');
	const store = tx.objectStore(STORE_MESSAGES);
	for (const msg of messages) {
		store.put({ ...msg, localId: msg.localId ?? `${msg.sender_id}-${msg.created_at ?? Date.now()}` });
	}
	return new Promise((resolve) => {
		tx.oncomplete = () => resolve(true);
	});
}

export async function loadMessages(limit = 100): Promise<StoredMessage[]> {
	const db = await openDb();
	const tx = db.transaction(STORE_MESSAGES, 'readonly');
	const store = tx.objectStore(STORE_MESSAGES);
	return new Promise((resolve) => {
		const req = store.getAll();
		req.onsuccess = () => {
			const sorted = (req.result as StoredMessage[]).sort(
				(a, b) => (a.created_at ?? 0) - (b.created_at ?? 0)
			);
			resolve(sorted.slice(-limit));
		};
	});
}

export function saveDraft(key: string, value: string) {
	localStorage.setItem(`draft:${key}`, value);
}

export function readDraft(key: string): string {
	return localStorage.getItem(`draft:${key}`) ?? '';
}

export function clearDraft(key: string) {
	localStorage.removeItem(`draft:${key}`);
}

