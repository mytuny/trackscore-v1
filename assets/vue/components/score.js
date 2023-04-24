export default {
    delimiters: ['${', '}$'],
    template: '#tpl-score',
    props: ['t', 'n', 'a'],
    data() {
        return {
            score: 0,
            name: this.n ?? '',
            edit: false
        };
    },
    methods: {
        reset() {
            this.score = 0;

            this.$root.handleUpdateScoreEvent();
        },
        addScore(s) {
            if (this.a === false) return;
            this.score = this.score + parseInt(s);
            if (this.score < 0) this.score = 0;

            this.$root.handleUpdateScoreEvent();
        },
        updateName() {
            this.edit = false;

            this.$root.handleUpdateScoreEvent();
        }
    }
};