import FirebaseService from '../firebase';

export  default {
    delimiters: ['${', '}$'],
    data() {
        return {
            isEditable: window.vueInit.isEditable ?? false,
            firebase: {
                document: window.vueInit.documentId ?? ''
            }
        };
    },
    async mounted() {
        if (this.firebase.document != '') {
            const board = await FirebaseService.getBoard(this.firebase.document);
            if (board !== null) {
                this.update(board);

                if (board.timer.ticking === true) {
                    this.$refs.timer.start(false);
                }

                FirebaseService.listenBoardChanges(this.firebase.document, (doc) => {
                    const data = doc.data();
                    this.update(data);
        
                    let timerData = this.$refs.timer.$data;
        
                    if (timerData.tik === true && timerData.interval === null) {
                        this.$refs.timer.start(false);
                    } else if (timerData.tik === false && timerData.interval !== null) {
                        this.$refs.timer.stop(false);
                    }
                });
            }
        } 
    },
    methods: {
        toggleFullscreen() {
            var elem = document.querySelector('#vue-app');
            if (elem.offsetHeight == screen.height) {
                this.closeFullscreen();
            } else {
                this.openFullscreen();
            }
        },

        openFullscreen() {
            var elem = document.querySelector('#vue-app');
            if (elem.requestFullscreen) {
                elem.requestFullscreen();
            } else if (elem.webkitRequestFullscreen) { /* Safari */
                elem.webkitRequestFullscreen();
            } else if (elem.msRequestFullscreen) { /* IE11 */
                elem.msRequestFullscreen();
            }
        },

        closeFullscreen() {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) { /* Safari */
                document.webkitExitFullscreen();
            } else if (document.msExitFullscreen) { /* IE11 */
                document.msExitFullscreen();
            }
        },

        toggleEdit() {
            this.isEditable = !this.isEditable;
        },

        async save() {
            // stop the timer if it's running
            if (this.$refs.timer.tik === true) {
                this.$refs.timer.stop();
            }

            let scoreHomeData = this.$refs.scoreHome.$data;
            let scoreAwayData = this.$refs.scoreAway.$data;
            let timerData = this.$refs.timer.$data;

            const board = {
                home: {
                    name: scoreHomeData.name,
                    score: scoreHomeData.score,
                },
                away: {
                    name: scoreAwayData.name,
                    score: scoreAwayData.score,
                },
                timer: {
                    seconds: timerData.timer,
                    direction: timerData.direction,
                    ticking: timerData.tik,
                    startAt: null
                }
            };

            if (this.firebase.document != '') {
                FirebaseService.updateBoard(this.firebase.document, board);
            } else{
                this.firebase.document = await FirebaseService.createBoard(board);
                $.post('/api/score-board', {docId: this.firebase.document})
                .done(function (r) {
                    if (document.querySelector('#is-authenticated').value == 'false') {
                        let localBoards = localStorage.getItem('scoreboards') ?? '';
                        localBoards = localBoards.length > 0 ? localBoards + ',' + r.document : r.document;
                        localStorage.setItem('scoreboards', localBoards);
                    }
                    window.location.replace('/score-board/' + r.document);
                })
                .fail(function (e) {
                    console.log('Something went wrong', e);
                });
            }
        },

        update(board) {
            let scoreHomeData = this.$refs.scoreHome.$data;
            let scoreAwayData = this.$refs.scoreAway.$data;
            let timerData = this.$refs.timer.$data;
            
            scoreHomeData.name = board.home.name;
            scoreHomeData.score = board.home.score;

            scoreAwayData.name = board.away.name;
            scoreAwayData.score = board.away.score;

            timerData.timer = board.timer.seconds;
            timerData.direction = board.timer.direction;
            timerData.tik = board.timer.ticking;

            if (board.timer.ticking === true && board.timer.startAt !== null) {
                const timeout = Math.ceil((Date.now() / 1000) - board.timer.startAt.seconds);
                
                if (board.timer.direction == 'up') {
                    timerData.timer = board.timer.seconds + timeout;
                }
                else if (board.timer.direction == 'down') {
                    timerData.timer = board.timer.seconds - timeout;
                }
            }
        },

        share() {
            $('#modal-share-score-board').modal('show');
        },

        handleTimerStartedEvent() {
            if (this.firebase.document == '') return;

            let timerData = this.$refs.timer.$data;

            const board = {
                timer: {
                    seconds: timerData.timer,
                    direction: timerData.direction,
                    ticking: timerData.tik,
                    startAt: null
                }
            };

            FirebaseService.updateBoard(this.firebase.document, board, true);
        },

        handleTimerStopedEvent() {
            if (this.firebase.document == '') return;
            
            let timerData = this.$refs.timer.$data;

            const board = {
                timer: {
                    seconds: timerData.timer,
                    direction: timerData.direction,
                    ticking: timerData.tik,
                    startAt: null
                }
            };

            FirebaseService.updateBoard(this.firebase.document, board);
        },

        handleTimerUpdatedEvent() {
            if (this.firebase.document == '') return;
            
            let timerData = this.$refs.timer.$data;

            const board = {
                timer: {
                    seconds: timerData.timer,
                    direction: timerData.direction,
                    ticking: timerData.tik
                }
            };

            FirebaseService.updateBoard(this.firebase.document, board);
        },

        handleUpdateScoreEvent() {
            if (this.firebase.document == '') return;
            
            let scoreHomeData = this.$refs.scoreHome.$data;
            let scoreAwayData = this.$refs.scoreAway.$data;

            const board = {
                home: {
                    name: scoreHomeData.name,
                    score: scoreHomeData.score
                },
                away: {
                    name: scoreAwayData.name,
                    score: scoreAwayData.score
                }
            };

            FirebaseService.updateBoard(this.firebase.document, board);
        }
    }
};