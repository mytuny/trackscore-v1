export default {
    delimiters: ['${', '}$'],
    template: '#tpl-timer',
    props: ['m', 's', 't', 'a'],
    data() {
        return {
            timer: 60 * parseInt(this.m) + parseInt(this.s),
            tik: false,
            interval: null,
            direction: 'up', // 'up' | 'down'
        };
    },
    mounted() {
        if (this.t  === true) {
            this.clock();
        }
    },
    methods: {
        minutes() {
            return Math.floor(this.timer / 60);
        },
        seconds() {
            let s = this.timer % 60;
            return s > 9 ? "" + s : "0" + s;
        },
        clock() {
            if (this.a === false) return;
            this.tik ? this.stop() : this.start();
        },
        start(event = true) {
            if (this.timer < 0) return;
            
            this.interval = setInterval(function () {
                if (this.direction == 'up') {
                    this.timer++;
                } else {
                    if (this.timer <= 0) {
                        this.stop();
                    } else {
                        this.timer--;
                    }
                }
            }.bind(this), 1000);
            this.tik = true;
            
            if (event === true) {
                this.$root.handleTimerStartedEvent();
            }
        },
        stop(event = true) {
            clearInterval(this.interval);
            this.tik = false;
            this.interval = null;
            
            if (event === true) {
                this.$root.handleTimerStopedEvent();
            }
        },
        reset() {
            this.timer = 0;
            this.tik = false;
            if (this.interval !== null) {
                clearInterval(this.interval);
                this.interval = null;
            }

            this.$root.handleTimerUpdatedEvent();
        },
        addSeconds(s) {
            this.timer = this.timer + parseInt(s);
            if (this.timer < 0) this.timer = 0;

            this.$root.handleTimerUpdatedEvent();
        },
        addMinutes(m) {
            this.timer = this.timer + 60 * parseInt(m);
            if (this.timer < 0) this.timer = 0;

            this.$root.handleTimerUpdatedEvent();
        },
        flipTickingDirection() {
            if (this.direction == 'up') {
                this.direction = 'down';
            } else {
                this.direction = 'up';
            }

            this.$root.handleTimerUpdatedEvent();
        }
    }
};