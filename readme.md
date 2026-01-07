## 营销中台

*推荐使用rebase*

1. git checkout master
2. git pull
3. git checkout feature/xxx
4. git rebase -i HEAD~2 
5. git rebase master---->解决冲突--->git rebase --continue
6. git checkout master
7. git merge feature/xxx
8. git push
