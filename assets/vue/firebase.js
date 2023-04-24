import { initializeApp } from '@firebase/app';
import { getFirestore, collection, doc, getDoc, addDoc, updateDoc, serverTimestamp, onSnapshot } from '@firebase/firestore';

const firebaseConfig = {
    apiKey: "AIzaSyBa7CBw0OuoAVgENBXxrqXbNEWXPYp4Sb0",
    authDomain: "trackscoreonline.firebaseapp.com",
    projectId: "trackscoreonline",
    storageBucket: "trackscoreonline.appspot.com",
    messagingSenderId: "397873518201",
    appId: "1:397873518201:web:756bd13c46b98fbbbea6a8"
};
  
// Initialize Firebase
const firebaseApp = initializeApp(firebaseConfig);
const firestore = getFirestore(firebaseApp);
const boardsCollection = collection(firestore, 'boards');

export default {
    async getBoard(docId) {
        try {
            const docRef = doc(firestore, 'boards', docId);
            const docSnap = await getDoc(docRef);
            if (docSnap.exists()) {
                return docSnap.data();
            } else {
                console.log("Document does not exist");
            }
        } catch (e) {
            console.error("Error retreiving document: ", e);
        }
        
        return null;
    },

    async createBoard(board) {
        try {
            const docRef = await addDoc(boardsCollection, board);
            return docRef.id;
        } catch (e) {
            console.error("Error adding document: ", e);
        }
    },

    updateBoard(docId, board, setStartedTime = false) {
        if (setStartedTime) {
            board.timer.startAt = serverTimestamp();
        }
        try {
            const docRef = doc(firestore, 'boards', docId);
            updateDoc(docRef, board);
        } catch (e) {
            console.error("Error updating document: ", e);
        }
    },

    listenBoardChanges(boardId, callback) {
        onSnapshot(doc(firestore, 'boards', boardId), callback);
    }
};