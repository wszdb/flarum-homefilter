import app from 'flarum/forum/app';

app.initializers.add('wszdb/flarum-homefilter', () => {
  // Filtering is applied server-side by the DiscussionSearcher mutator.
});
